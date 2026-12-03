<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * The reviewer's name and the time, written across every paper they open.
 * Shown as an overlay on the page for all scans, and drawn into the pixels of
 * JPG and PNG scans before they leave the server, so a saved copy or a
 * screenshot still says who opened it. It deters; it cannot prevent copying.
 */
class PaperWatermark
{
    public static function text(User $user): string
    {
        return $user->name.' · '.$user->email.' · '.now()->format('Y-m-d H:i');
    }

    /** The image with the text tiled across it, or null when GD is missing or the image cannot be read. */
    public static function stamp(string $bytes, string $mime, string $text): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagerotate')) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return null;
        }
        imagealphablending($image, true);

        $w = imagesx($image);
        $h = imagesy($image);

        // Built-in GD font only (no font file to ship): draw small, scale up, rotate.
        $label = 'MAURISAFE CONFIDENTIAL - '.Str::ascii(str_replace(' · ', ' - ', $text));
        $font = 5;
        $tw = imagefontwidth($font) * strlen($label) + 8;
        $th = imagefontheight($font) + 6;
        $small = imagecreatetruecolor($tw, $th);
        imagesavealpha($small, true);
        $clear = imagecolorallocatealpha($small, 0, 0, 0, 127);
        imagefill($small, 0, 0, $clear);
        imagestring($small, $font, 4, 3, $label, imagecolorallocatealpha($small, 15, 80, 90, 88));

        $scale = max(1.0, min(3.0, $w / 900));
        $big = imagecreatetruecolor((int) ($tw * $scale), (int) ($th * $scale));
        imagesavealpha($big, true);
        imagealphablending($big, false);
        imagefill($big, 0, 0, imagecolorallocatealpha($big, 0, 0, 0, 127));
        imagecopyresampled($big, $small, 0, 0, 0, 0, imagesx($big), imagesy($big), $tw, $th);
        $tile = imagerotate($big, 28, imagecolorallocatealpha($big, 0, 0, 0, 127));
        imagesavealpha($tile, true);

        $sx = imagesx($tile);
        $sy = imagesy($tile);
        $stepY = max(140, (int) ($sy * 0.9));
        for ($y = -$sy / 2, $row = 0; $y < $h; $y += $stepY, $row++) {
            for ($x = ($row % 2 ? -$sx / 2 : 0) - $sx / 4; $x < $w; $x += (int) ($sx * 0.95)) {
                imagecopy($image, $tile, (int) $x, (int) $y, 0, 0, $sx, $sy);
            }
        }

        ob_start();
        $mime === 'image/png' ? imagepng($image, null, 6) : imagejpeg($image, null, 88);
        $out = (string) ob_get_clean();

        imagedestroy($image);
        imagedestroy($small);
        imagedestroy($big);
        imagedestroy($tile);

        return $out !== '' ? $out : null;
    }
}
