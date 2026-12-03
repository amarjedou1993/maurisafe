<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one reviewer may see: a whole course (every session, past and future)
 * or a single session. Exactly one of course_id / course_session_id is set.
 */
class ReviewerAssignment extends Model
{
    protected $fillable = ['user_id', 'course_id', 'course_session_id', 'assigned_by'];

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            if (($a->course_id === null) === ($a->course_session_id === null)) {
                throw new \LogicException('A reviewer assignment needs exactly one of a course or a session.');
            }
        });
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id')->withTrashed();
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function isWholeCourse(): bool
    {
        return $this->course_id !== null;
    }

    /** The course this assignment belongs to, either way. */
    public function courseModel(): ?Course
    {
        return $this->isWholeCourse() ? $this->course : $this->session?->course;
    }
}
