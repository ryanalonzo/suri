<?php

namespace App\Models;

use App\Enums\EvaluationStatus;
use App\Enums\TranscriptPass;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'interview_id',
        'status',
        'transcript_pass',
        'rubric_set_snapshot',
        'prompt_version',
        'bluff_prompt_version',
        'model',
        'provider',
        'raw_response',
        'schema_valid',
        'input_tokens',
        'output_tokens',
        'audio_seconds',
        'cost_centavos',
        'latency_ms',
        'idempotency_key',
        'error',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EvaluationStatus::class,
            'transcript_pass' => TranscriptPass::class,
            'rubric_set_snapshot' => 'array',
            'raw_response' => 'array',
            'schema_valid' => 'boolean',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'audio_seconds' => 'integer',
            'cost_centavos' => 'integer',
            'latency_ms' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Interview, $this>
     */
    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    /**
     * @return HasMany<SkillScore, $this>
     */
    public function skillScores(): HasMany
    {
        return $this->hasMany(SkillScore::class);
    }

    /**
     * @return HasOne<Scorecard, $this>
     */
    public function scorecard(): HasOne
    {
        return $this->hasOne(Scorecard::class);
    }

    /**
     * @return HasOne<ProcessAudit, $this>
     */
    public function processAudit(): HasOne
    {
        return $this->hasOne(ProcessAudit::class);
    }
}
