<?php

namespace App\Models;

use App\Enums\SkillStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\SkillScoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkillScore extends Model
{
    /** @use HasFactory<SkillScoreFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'evaluation_id',
        'competency_id',
        'score',
        'status',
        'depth_level_reached',
        'confidence',
        'weight_applied',
        'rationale',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'status' => SkillStatus::class,
            'depth_level_reached' => 'integer',
            'weight_applied' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /**
     * @return BelongsTo<Competency, $this>
     */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    /**
     * @return HasMany<Evidence, $this>
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }
}
