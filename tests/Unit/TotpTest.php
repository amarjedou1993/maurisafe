<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** RFC 6238 appendix B, SHA-1 secret "12345678901234567890". */
    public function test_it_matches_the_rfc_6238_test_vectors(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $totp = new Totp(digits: 8);

        $vectors = [59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471', 1234567890 => '89005924', 2000000000 => '69279037'];
        foreach ($vectors as $time => $expected) {
            $this->assertSame($expected, $totp->codeAt($secret, $totp->timestep($time)), "time {$time}");
        }
    }

    public function test_base32_round_trips(): void
    {
        $bytes = random_bytes(20);
        $this->assertSame($bytes, Totp::base32Decode(Totp::base32Encode($bytes)));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', (new Totp)->generateSecret());
    }

    public function test_verify_allows_one_step_of_drift_and_no_more(): void
    {
        $totp = new Totp;
        $secret = $totp->generateSecret();
        $now = 1_800_000_000;
        $step = $totp->timestep($now);

        $this->assertSame($step, $totp->verify($secret, $totp->codeAt($secret, $step), 1, $now));
        $this->assertSame($step - 1, $totp->verify($secret, $totp->codeAt($secret, $step - 1), 1, $now));
        $this->assertNull($totp->verify($secret, $totp->codeAt($secret, $step - 2), 1, $now));
        $this->assertNull($totp->verify($secret, 'abcdef', 1, $now));
        $this->assertNull($totp->verify($secret, '12345', 1, $now));
    }

    public function test_provisioning_uri_has_issuer_and_secret(): void
    {
        $uri = (new Totp)->provisioningUri('ABCDEF', 'staff@maurisafe.com', 'Maurisafe');

        $this->assertStringStartsWith('otpauth://totp/Maurisafe:staff%40maurisafe.com?', $uri);
        $this->assertStringContainsString('secret=ABCDEF', $uri);
        $this->assertStringContainsString('issuer=Maurisafe', $uri);
    }
}
