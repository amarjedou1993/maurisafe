<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves a course photo under public/uploads/courses.
 *
 * The photo keeps its own shape (width : height). Very large photos are scaled
 * down to MAX_WIDTH, never cropped or stretched, and re-saved, which also strips
 * camera data such as GPS position. Without the GD extension the file is kept as sent.
 */
class CourseImage
{
    public const MAX_WIDTH = 2000;

    public const MAX_KB = 6144;

    public const MIN_WIDTH = 800;

    public static function disk()
    {
        return Storage::disk('uploads');
    }

    /** @return array{image_path: string, image_width: int, image_height: int} */
    public static function store(Course $course, UploadedFile $file): array
    {
        [$width, $height, $type] = getimagesize($file->getRealPath()) ?: [0, 0, 0];
        $base = 'courses/'.Str::limit($course->slug ?: 'course', 60, '').'-'.Str::lower(Str::random(8));

        $resized = self::resize($file->getRealPath(), (int) $width, (int) $height, (int) $type);
        if ($resized !== null) {
            [$binary, $ext, $width, $height] = $resized;
            $path = $base.'.'.$ext;
            self::disk()->put($path, $binary);
        } else {
            $path = $base.'.'.($file->guessExtension() ?: 'jpg');
            self::disk()->putFileAs(dirname($path), $file, basename($path));
        }

        return ['image_path' => $path, 'image_width' => (int) $width, 'image_height' => (int) $height];
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'courses/')) {
            self::disk()->delete($path);
        }
    }

    /** @return array{0: string, 1: string, 2: int, 3: int}|null binary, extension, width, height */
    private static function resize(string $source, int $width, int $height, int $type): ?array
    {
        if (! function_exists('imagecreatetruecolor') || $width < 1 || $height < 1) {
            return null;
        }

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };
        if (! $image) {
            return null;
        }

        $newWidth = min($width, self::MAX_WIDTH);
        $newHeight = (int) round($height * $newWidth / $width); // same shape, never cropped

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        $keepAlpha = $type === IMAGETYPE_PNG;
        if ($keepAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
        }
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        if ($keepAlpha) {
            imagepng($canvas, null, 8);
            $ext = 'png';
        } else {
            imagejpeg($canvas, null, 84);
            $ext = 'jpg';
        }
        $binary = (string) ob_get_clean();
        imagedestroy($image);
        imagedestroy($canvas);

        return [$binary, $ext, $newWidth, $newHeight];
    }
}
