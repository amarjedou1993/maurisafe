<?php

namespace App\Models;

use App\Enums\ExamResult;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A trainee sitting one exam: the result, the score and the scanned paper.
 * The hub record that phase 5 reviewers read.
 *
 * @property ExamResult $result
 * @property Carbon|null $result_recorded_at
 */
class ExamAttempt extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'trainee_id', 'exam_session_id', 'attempt_number', 'result', 'score', 'max_score', 'with_distinction',
        'result_recorded_by', 'result_recorded_at', 'certificate_number', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'result' => ExamResult::class,
            'score' => 'float',
            'max_score' => 'float',
            'with_distinction' => 'boolean',
            'result_recorded_at' => 'datetime',
            'attempt_number' => 'integer',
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

    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Trainee::class)->withTrashed();
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'result_recorded_by');
    }

    /** Every file ever uploaded for this attempt, newest first. */
    public function papers(): HasMany
    {
        return $this->hasMany(ExamPaper::class)->latest('id');
    }

    /** The paper in force: the one not replaced. */
    public function currentPaper(): HasOne
    {
        return $this->hasOne(ExamPaper::class)->whereNull('replaced_at')->latest('id');
    }

    /** Every version of every reviewer's review, newest first. */
    public function reviewComments(): HasMany
    {
        return $this->hasMany(ReviewComment::class)->latest('id');
    }

    /** The reviews in force: one per reviewer. */
    public function currentReviews(): HasMany
    {
        return $this->hasMany(ReviewComment::class)->where('is_current', true)->latest('id');
    }

    /** 12 out of 15 → 80. */
    public function percent(): ?int
    {
        if ($this->score === null || ! $this->max_score) {
            return null;
        }

        return (int) round($this->score / $this->max_score * 100);
    }

    /** "Distinction", "Pass", "Fail", "Absent" or "Not marked". */
    public function gradeLabel(): string
    {
        return $this->result === ExamResult::Pass && $this->with_distinction ? __('Distinction') : $this->result->label();
    }

    /** ms-status tone, with distinction shown apart from a plain pass. */
    public function gradeTone(): string
    {
        return $this->result === ExamResult::Pass && $this->with_distinction ? 'success ms-status--star' : $this->result->tone();
    }

    /** "12 / 15", or null before marking. */
    public function scoreLabel(): ?string
    {
        if ($this->score === null) {
            return null;
        }

        return ExamSession::mark($this->score).' / '.ExamSession::mark($this->max_score);
    }

    public function isResit(): bool
    {
        return $this->attempt_number > 1;
    }
}
