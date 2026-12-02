<?php

namespace App\Models;

use App\Enums\Accreditation;
use App\Enums\CourseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A course profile. Language-neutral fields here; visible text in course_translations.
 *
 * @property CourseStatus $status
 * @property Accreditation|null $accreditation
 */
class Course extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug', 'status', 'category', 'accreditation', 'duration_days', 'duration_hours', 'image_path',
        'registration_url', 'is_featured', 'sort_order', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'accreditation' => Accreditation::class,
            'duration_days' => 'float',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CourseTranslation::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class);
    }

    /** Sessions the public may see and book, soonest first. */
    public function upcomingSessions(): HasMany
    {
        return $this->sessions()->publicUpcoming()->orderBy('starts_on');
    }

    /** Only courses the public may see. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', CourseStatus::Published)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** Text in the current language, falling back to English. */
    public function translation(?string $locale = null): CourseTranslation
    {
        $locale ??= app()->getLocale();
        $rows = $this->relationLoaded('translations') ? $this->translations : $this->translations()->get();

        return $rows->firstWhere('locale', $locale)
            ?? $rows->firstWhere('locale', config('app.fallback_locale', 'en'))
            ?? $rows->first()
            ?? new CourseTranslation(['title' => $this->slug]);
    }

    public function title(): string
    {
        return $this->translation()->title;
    }

    /** Public URL of the course page in a language. */
    public function url(?string $locale = null): string
    {
        return localized_route('courses.show', ['course' => $this->slug], $locale);
    }

    /** Photo URL, or null while the course has no photo yet. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : photo_url('course-'.$this->slug);
    }

    /** Icon for the course's subject, used on placeholders and lists. */
    public function icon(): string
    {
        return match ($this->category) {
            'first-aid' => 'heart-pulse',
            'fire' => 'flame',
            'height', 'confined-space' => 'hard-hat',
            'risk' => 'clipboard',
            default => 'shield',
        };
    }

    public function durationLabel(): ?string
    {
        return duration_label($this->duration_days, $this->duration_hours);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
