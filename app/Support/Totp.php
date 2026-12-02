<?php

namespace App\Support;

/**
 * Time-based one-time passwords (RFC 6238), written in-house so the
 * project has no third-party auth package. Works with Google Authenticator,
 * Microsoft Authenticator, 1Password, Authy and similar apps.
 */
class Totp
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function __construct(
        private readonly int $digits = 6,
        private readonly int $period = 30,
    ) {}

    /** A new random secret, base32 encoded (160 bits, as RFC 4226 recommends). */
    public function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /** The current time step (counter) for a Unix timestamp. */
    public function timestep(?int $timestamp = null): int
    {
        return intdiv($timestamp ?? time(), $this->period);
    }

    /** The code for a given time step. */
    public function codeAt(string $secret, int $timestep): string
    {
        $key = self::base32Decode($secret);
        $counter = pack('N*', 0, $timestep); // 8-byte big-endian counter
        $hash = hash_hmac('sha1', $counter, $key, true);

        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($binary % (10 ** $this->digits)), $this->digits, '0', STR_PAD_LEFT);
    }

    /**
     * Check a code, allowing $window steps of clock drift either way.
     * Returns the matching time step (so the caller can block replays), or null.
     */
    public function verify(string $secret, string $code, int $window = 1, ?int $timestamp = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{'.$this->digits.'}$/', $code)) {
            return null;
        }

        $current = $this->timestep($timestamp);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->codeAt($secret, $current + $i), $code)) {
                return $current + $i;
            }
        }

        return null;
    }

    /** The otpauth:// URI that authenticator apps read from the QR code. */
    public function provisioningUri(string $secret, string $account, string $issuer): string
    {
        $label = rawurlencode($issuer).':'.rawurlencode($account);

        return 'otpauth://totp/'.$label.'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => $this->digits,
            'period' => $this->period,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::BASE32_ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(preg_replace('/[\s=]/', '', $encoded) ?? '');
        $bits = '';
        foreach (str_split($encoded) as $char) {
            $pos = strpos(self::BASE32_ALPHABET, $char);
            if ($pos === false) {
                throw new \InvalidArgumentException('Invalid base32 character.');
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
