<?php

namespace App\Models;

use App\Enums\RubricSource;
use App\Enums\RubricStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\RubricFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rubric extends Model
{
    /** @use HasFactory<RubricFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'competency_id',
        'parent_rubric_id',
        'version',
        'status',
        'source',
        'scoring_guide',
        'model_answers',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'changelog',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => RubricStatus::class,
            'source' => RubricSource::class,
            'scoring_guide' => 'array',
            'model_answers' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Competency, $this>
     */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<Rubric, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Rubric::class, 'parent_rubric_id');
    }

    /**
     * @return HasMany<RubricQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(RubricQuestion::class);
    }
}
