<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\RubricQuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RubricQuestion extends Model
{
    /** @use HasFactory<RubricQuestionFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'rubric_id',
        'parent_question_id',
        'depth_level',
        'question_text',
        'read_aloud_text',
        'intent',
        'expected_signals',
        'red_flags',
        'model_answer',
        'trigger_condition',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'depth_level' => 'integer',
            'display_order' => 'integer',
            'expected_signals' => 'array',
            'red_flags' => 'array',
            'model_answer' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Rubric, $this>
     */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class);
    }

    /**
     * @return BelongsTo<RubricQuestion, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(RubricQuestion::class, 'parent_question_id');
    }

    /**
     * Follow-up questions in the drill-down tree.
     *
     * @return HasMany<RubricQuestion, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(RubricQuestion::class, 'parent_question_id');
    }
}
