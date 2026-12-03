<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A scanned exam paper (PDF or image) on the private "papers" disk. Never
 * public: it is only streamed by Admin\PaperController after a check, and every
 * view is written to the audit log. Replacing a paper keeps the old file.
 *
 * @property Carbon|null $replaced_at
 */
class ExamPaper extends Model
{
    use HasUlids;

    protected $fillable = [
        'exam_attempt_id', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'page_count', 'sha256',
        'uploaded_by', 'replaced_at', 'replaced_by_id',
    ];

    protected function casts(): array
    {
        return [
            'replaced_at' => 'datetime',
            'size_bytes' => 'integer',
            'page_count' => 'integer',
        ];
    }

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id')->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /** "1.4 MB" */
    public function sizeLabel(): string
    {
        $kb = $this->size_bytes / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 1).' MB' : max(1, (int) round($kb)).' KB';
    }
}
