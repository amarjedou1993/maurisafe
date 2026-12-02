<?php

namespace App\Models;

use App\Enums\RequestType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A "Reserve a seat" request from the public site. No account is created. */
class Registration extends Model
{
    protected $fillable = [
        'course_id', 'course_session_id', 'request_type', 'full_name', 'email', 'phone', 'company',
        'participants', 'preferred_dates', 'training_language', 'location_preference', 'message', 'locale',
        'status', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'request_type' => RequestType::class,
            'participants' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }
}
