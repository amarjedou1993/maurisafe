<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Enums\RequestType;
use App\Enums\TrainingLanguage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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
            'status' => RegistrationStatus::class,
            'participants' => 'integer',
            'handled_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id')->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Internal staff notes, newest first. */
    public function notes(): MorphMany
    {
        return $this->morphMany(StaffNote::class, 'notable')->latest('id');
    }

    public function isPrivate(): bool
    {
        return $this->request_type === RequestType::PrivateSession;
    }

    public function trainingLanguageLabel(): ?string
    {
        return $this->training_language ? TrainingLanguage::tryFrom($this->training_language)?->label() : null;
    }

    public function locationPreferenceLabel(): ?string
    {
        return match ($this->location_preference) {
            'our_centre' => __('At our training centre'),
            'client_site' => __('At the client’s site'),
            'online' => __('Online'),
            default => null,
        };
    }

    /** International digits for tel: and WhatsApp links. A local 8-digit number gets Mauritania's 222. */
    public function phoneDigits(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        $digits = str_starts_with($digits, '00') ? substr($digits, 2) : $digits;

        return strlen($digits) === 8 ? '222'.$digits : $digits;
    }
}
