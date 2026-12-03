<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A trainee's place on a course session's list. */
class Enrollment extends Model
{
    protected $fillable = ['course_session_id', 'trainee_id', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['status' => EnrollmentStatus::class];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id')->withTrashed();
    }

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class)->withTrashed();
    }
}
