<?php

namespace App\Models;

use App\Enums\Speaker;
use App\Enums\TranscriptPass;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\TranscriptTurnFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranscriptTurn extends Model
{
    /** @use HasFactory<TranscriptTurnFactory> */
    use BelongsToOrganization, HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'organization_id',
        'interview_id',
        'recording_id',
        'pass',
        'speaker',
        'turn_index',
        'started_ms',
        'ended_ms',
        'text',
        'confidence',
    ];

    protected function casts(): array
    {
        return [
            'pass' => TranscriptPass::class,
            'speaker' => Speaker::class,
            'turn_index' => 'integer',
            'started_ms' => 'integer',
            'ended_ms' => 'integer',
            'confidence' => 'float',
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
     * @return BelongsTo<Recording, $this>
     */
    public function recording(): BelongsTo
    {
        return $this->belongsTo(Recording::class);
    }
}
