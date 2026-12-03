<?php

namespace App\Models;

use App\Enums\ReviewVerdict;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One version of a reviewer's review of a passed trainee's paper: a verdict
 * plus an optional comment. Never edited or deleted: a change inserts a new
 * version (version + 1, supersedes_id) and the old one gets is_current = false.
 *
 * @property ReviewVerdict $verdict
 * @property Carbon|null $read_by_admin_at
 */
class ReviewComment extends Model
{
    protected $fillable = ['exam_attempt_id', 'reviewer_id', 'verdict', 'body', 'version', 'supersedes_id', 'is_current', 'read_by_admin_at'];

    protected function casts(): array
    {
        return [
            'verdict' => ReviewVerdict::class,
            'version' => 'integer',
            'is_current' => 'boolean',
            'read_by_admin_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Only the is_current flag and the admin's "read" mark may change on a saved row.
        static::updating(function (self $c) {
            if (array_diff(array_keys($c->getDirty()), ['is_current', 'read_by_admin_at', 'updated_at']) !== []) {
                throw new \LogicException('A saved review cannot be rewritten. Save a new version instead.');
            }
        });
        static::deleting(fn () => throw new \LogicException('Reviews are never deleted.'));
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->where('review_comments.is_current', true);
    }

    public function isEdit(): bool
    {
        return $this->version > 1;
    }
}
