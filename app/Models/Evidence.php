<?php

namespace App\Models;

use App\Enums\SignalType;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\EvidenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidence extends Model
{
    /** @use HasFactory<EvidenceFactory> */
    use BelongsToOrganization, HasFactory;

    protected $table = 'evidence';

    const UPDATED_AT = null;

    protected $fillable = [
        'organization_id',
        'skill_score_id',
        'transcript_turn_id',
        'quote',
        'start_ms',
        'end_ms',
        'why_it_matters',
        'signal_type',
        'depth_level',
    ];

    protected function casts(): array
    {
        return [
            'signal_type' => SignalType::class,
            'start_ms' => 'integer',
            'end_ms' => 'integer',
            'depth_level' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SkillScore, $this>
     */
    public function skillScore(): BelongsTo
    {
        return $this->belongsTo(SkillScore::class);
    }

    /**
     * @return BelongsTo<TranscriptTurn, $this>
     */
    public function transcriptTurn(): BelongsTo
    {
        return $this->belongsTo(TranscriptTurn::class);
    }
}
