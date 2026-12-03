<?php

namespace App\Models;

use App\Enums\IdType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A person who takes a course. Personal data: staff only, never on the public
 * site. Trainees have no login; the ulid is used in every URL.
 *
 * @property IdType|null $id_type
 * @property Carbon|null $date_of_birth
 */
class Trainee extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'full_name', 'id_type', 'id_number', 'date_of_birth', 'nationality', 'company', 'job_title',
        'email', 'phone', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'id_type' => IdType::class,
            'date_of_birth' => 'date',
        ];
    }

    /** The ulid column, not the primary key, gets a ULID on create. */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /** The most recent exam attempt. */
    public function latestAttempt(): HasOne
    {
        return $this->hasOne(ExamAttempt::class)->latestOfMany();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Search by name, ID number, company, phone or email. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term)).'%';
        $query->where(fn (Builder $w) => $w->where('full_name', 'like', $like)
            ->orWhere('id_number', 'like', $like)
            ->orWhere('company', 'like', $like)
            ->orWhere('phone', 'like', $like)
            ->orWhere('email', 'like', $like));
    }

    /** "National ID 1234567890", or null. */
    public function idLabel(): ?string
    {
        if (blank($this->id_number)) {
            return null;
        }

        return ($this->id_type?->label() ?? __('ID')).' '.$this->id_number;
    }

    public function phoneDigits(): string
    {
        return preg_replace('/\D+/', '', (string) $this->phone);
    }
}
