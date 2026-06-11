<?php

namespace App\Models;

use App\Enums\Recommendation;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ScorecardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scorecard extends Model
{
    /** @use HasFactory<ScorecardFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'evaluation_id',
        'overall_score',
        'overall_basis',
        'recommendation',
        'recommendation_rationale',
        'coverage_complete',
        'must_verify_tested',
        'must_verify_total',
        'narrative',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'decimal:1',
            'overall_basis' => 'array',
            'recommendation' => Recommendation::class,
            'coverage_complete' => 'boolean',
            'must_verify_tested' => 'integer',
            'must_verify_total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
