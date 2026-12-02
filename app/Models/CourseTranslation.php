<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseTranslation extends Model
{
    protected $fillable = [
        'locale', 'title', 'summary', 'overview', 'target_audience', 'duration_text', 'certification',
        'awarding_body', 'assessment', 'delivery_options', 'cta_label',
        'objectives', 'modules', 'practical_skills', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'modules' => 'array',
            'practical_skills' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
