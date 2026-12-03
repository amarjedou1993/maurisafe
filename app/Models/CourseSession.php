<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\DeliveryMode;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingLanguage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One dated run of a course.
 *
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property SessionStatus $status
 * @property TrainingLanguage $language
 */
class CourseSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'course_id', 'reference', 'starts_on', 'ends_on', 'start_time', 'delivery_mode', 'language', 'location',
        'city', 'fee_amount', 'currency', 'capacity', 'instructor_name', 'status', 'is_public', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => SessionStatus::class,
            'delivery_mode' => DeliveryMode::class,
            'language' => TrainingLanguage::class,
            'is_public' => 'boolean',
            'fee_amount' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** "Reserve a seat" requests made for this session. */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Trainees on this session's list. */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Exams held during this session (usually one, on the last day). */
    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class)->orderBy('exam_date')->orderBy('id');
    }

    /** Not in the archive, and its course is not archived either (what the Sessions list shows). */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at')
            ->whereHas('course', fn (Builder $q) => $q->where('status', '!=', CourseStatus::Archived));
    }

    /** Finished, cancelled or dated in the past: may be moved to the archive. */
    public function canBeArchived(): bool
    {
        return in_array($this->status, [SessionStatus::Completed, SessionStatus::Cancelled], true) || $this->isPast();
    }

    /** Public, still scheduled, not started yet, and its course is published. */
    public function scopePublicUpcoming(Builder $query): void
    {
        $query->where('is_public', true)
            ->whereNull('archived_at')
            ->where('status', SessionStatus::Scheduled)
            ->whereDate('starts_on', '>=', today())
            ->whereHas('course', fn (Builder $q) => $q->published());
    }

    /** "14 Dec 2026", "17–18 Dec 2026", "30 Dec 2026 – 2 Jan 2027", in the current language. */
    public function dateLabel(): string
    {
        $start = $this->starts_on->locale(app()->getLocale());
        $end = $this->ends_on?->locale(app()->getLocale());

        if ($end === null || $end->isSameDay($start)) {
            return $start->translatedFormat('j M Y');
        }
        if ($end->isSameMonth($start)) {
            return $start->translatedFormat('j').'–'.$end->translatedFormat('j M Y');
        }
        if ($end->isSameYear($start)) {
            return $start->translatedFormat('j M').' – '.$end->translatedFormat('j M Y');
        }

        return $start->translatedFormat('j M Y').' – '.$end->translatedFormat('j M Y');
    }

    /** Shown on the public site right now: public, scheduled, not started, course published. */
    public function isOnPublicSite(): bool
    {
        return $this->is_public
            && $this->status === SessionStatus::Scheduled
            && $this->starts_on->gte(today())
            && $this->course?->isLive();
    }

    public function isPast(): bool
    {
        return ($this->ends_on ?? $this->starts_on)->lt(today());
    }

    /**
     * Seats asked for in requests that are not declined. Uses the
     * requested_seats aggregate when the query loaded it.
     */
    public function seatsRequested(): int
    {
        if (array_key_exists('requested_seats', $this->attributes)) {
            return (int) $this->attributes['requested_seats'];
        }

        return (int) $this->registrations()->where('status', '!=', RegistrationStatus::Declined->value)->sum('participants');
    }

    public function placeLabel(): string
    {
        if ($this->delivery_mode === DeliveryMode::Online) {
            return __('Online');
        }

        return __($this->city ?: 'Nouakchott');
    }

    public function feeLabel(): ?string
    {
        if ($this->fee_amount === null) {
            return null;
        }

        $amount = rtrim(rtrim(number_format((float) $this->fee_amount, 2, '.', ','), '0'), '.');

        return $amount.' '.__($this->currency);
    }
}
