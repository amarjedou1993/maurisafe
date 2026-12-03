<?php

namespace App\Support;

use App\Models\ExamAttempt;
use App\Models\ExamPaper;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves scanned exam papers on the private "papers" disk.
 *
 * - The file name is random: no trainee name or ID ever appears in a path.
 * - Photos are re-encoded, which drops their metadata (camera, GPS, date).
 * - Replacing a paper keeps the old file and marks it replaced (soft replace).
 */
class PaperStore
{
    public const DISK = 'papers';

    /** Largest file accepted, in kilobytes (20 MB). */
    public const MAX_KB = 20480;

    public const MIMES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public static function store(UploadedFile $file, ExamAttempt $attempt, User $by): ExamPaper
    {
        $mime = (string) $file->getMimeType(); // read from the file's content, not its name
        $ext = self::MIMES[$mime] ?? throw new \InvalidArgumentException('Unsupported paper type: '.$mime);

        $contents = $mime === 'application/pdf' ? $file->get() : self::cleanImage($file->getRealPath(), $mime);
        $path = now()->format('Y/m').'/'.Str::lower((string) Str::ulid()).'.'.$ext;

        Storage::disk(self::DISK)->put($path, $contents);

        try {
            return DB::transaction(function () use ($attempt, $by, $file, $mime, $path, $contents) {
                $previous = $attempt->currentPaper()->lockForUpdate()->first();

                $paper = $attempt->papers()->create([
                    'disk' => self::DISK,
                    'path' => $path,
                    'original_name' => Str::limit(self::safeName($file->getClientOriginalName()), 250, ''),
                    'mime_type' => $mime,
                    'size_bytes' => strlen($contents),
                    'page_count' => $mime === 'application/pdf' ? self::pdfPageCount($contents) : 1,
                    'sha256' => hash('sha256', $contents),
                    'uploaded_by' => $by->getKey(),
                ]);

                $previous?->forceFill(['replaced_at' => now(), 'replaced_by_id' => $paper->id])->save();
                $paper->setRelation('replaced', $previous);

                return $paper;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }
    }

    /** Re-encode a JPEG or PNG with GD so no EXIF or other metadata is kept. Falls back to the original bytes. */
    private static function cleanImage(string $path, string $mime): string
    {
        $original = (string) file_get_contents($path);
        if (! function_exists('imagecreatefromstring')) {
            return $original;
        }

        $image = @imagecreatefromstring($original);
        if ($image === false) {
            return $original;
        }

        ob_start();
        if ($mime === 'image/png') {
            imagesavealpha($image, true);
            imagepng($image, null, 6);
        } else {
            imagejpeg($image, null, 90);
        }
        $clean = (string) ob_get_clean();
        imagedestroy($image);

        return $clean !== '' ? $clean : $original;
    }

    /** Best guess at the number of pages in a PDF (null if unknown). */
    private static function pdfPageCount(string $pdf): ?int
    {
        $n = preg_match_all('#/Type\s*/Page(?![a-zA-Z])#', $pdf);

        return $n > 0 ? min($n, 65000) : null;
    }

    /** Keep the uploaded name for staff, without path parts or control characters. */
    private static function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name) ?? '';

        return $name !== '' ? $name : 'paper';
    }
}
