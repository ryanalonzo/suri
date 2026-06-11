<?php

namespace App\Models;

use App\Enums\CompetencyCriticality;
use App\Enums\RubricStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\CompetencyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Competency extends Model
{
    /** @use HasFactory<CompetencyFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'position_id',
        'name',
        'slug',
        'description',
        'criticality',
        'weight',
        'job_post_reference',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'criticality' => CompetencyCriticality::class,
            'weight' => 'integer',
            'display_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * @return HasMany<Rubric, $this>
     */
    public function rubrics(): HasMany
    {
        return $this->hasMany(Rubric::class);
    }

    /**
     * The single live rubric version for this competency, if any.
     *
     * @return HasMany<Rubric, $this>
     */
    public function liveRubric(): HasMany
    {
        return $this->rubrics()->where('status', RubricStatus::Live->value);
    }
}
