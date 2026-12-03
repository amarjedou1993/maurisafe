<?php

namespace App\Models;

use App\Enums\ExamResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An exam held during a course session, for example the 15-question
 * Highfield paper on the last day. Its marking rules are kept here so a later
 * change never rewrites results already given.
 *
 * @property Carbon $exam_date
 */
class ExamSession extends Model
{
    public const DEFAULT_MAX_SCORE = 15;

    public const DEFAULT_PASS_PERCENT = 60;

    public const DEFAULT_DISTINCTION_PERCENT = 80;

    protected $fillable = [
        'course_session_id', 'exam_date', 'title', 'max_score', 'pass_percent', 'distinction_percent',
        'examiner_name', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'max_score' => 'integer',
            'pass_percent' => 'integer',
            'distinction_percent' => 'integer',
        ];
    }

    public function courseSession(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class)->withTrashed();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /** "Final exam" unless it was given a title. */
    public function name(): string
    {
        return filled($this->title) ? $this->title : __('Final exam');
    }

    /** Lowest score that passes: 60% of 15 is 9. */
    public function passScore(): float
    {
        return self::threshold($this->max_score, $this->pass_percent);
    }

    /** Lowest score with a distinction, or null when the exam has none. */
    public function distinctionScore(): ?float
    {
        return $this->distinction_percent ? self::threshold($this->max_score, $this->distinction_percent) : null;
    }

    /** Smallest whole or half mark at or above the percentage (scores move in halves at most). */
    private static function threshold(int $max, int $percent): float
    {
        return ceil($max * $percent / 100 * 2 - 1e-9) / 2;
    }

    /**
     * Result for a score under this exam's rules.
     *
     * @return array{0: ExamResult, 1: bool} result, with distinction
     */
    public function grade(float $score): array
    {
        if ($score < $this->passScore()) {
            return [ExamResult::Fail, false];
        }

        $distinction = $this->distinctionScore();

        return [ExamResult::Pass, $distinction !== null && $score >= $distinction];
    }

    /** "15 questions · pass 9 (60%) · distinction 12 (80%)" */
    public function rulesLabel(): string
    {
        $parts = [
            trans_choice('{1} Marked out of 1|[2,*] Marked out of :count', $this->max_score),
            __('pass :score (:percent%)', ['score' => self::mark($this->passScore()), 'percent' => $this->pass_percent]),
        ];
        if ($this->distinction_percent) {
            $parts[] = __('distinction :score (:percent%)', ['score' => self::mark((float) $this->distinctionScore()), 'percent' => $this->distinction_percent]);
        }

        return implode(' · ', $parts);
    }

    /** 9 → "9", 9.5 → "9.5" */
    public static function mark(?float $score): string
    {
        if ($score === null) {
            return '';
        }

        return rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.');
    }
}
