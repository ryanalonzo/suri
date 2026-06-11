<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\RecordingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recording extends Model
{
    /** @use HasFactory<RecordingFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'interview_id',
        'consent_record_id',
        'storage_disk',
        'storage_key',
        'original_filename',
        'mime_type',
        'size_bytes',
        'checksum_sha256',
        'duration_ms',
        'channels',
        'channel_map',
        'sample_rate',
        'pass1_completed_at',
        'pass2_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'duration_ms' => 'integer',
            'channels' => 'integer',
            'channel_map' => 'array',
            'sample_rate' => 'integer',
            'pass1_completed_at' => 'datetime',
            'pass2_completed_at' => 'datetime',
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
     * @return BelongsTo<ConsentRecord, $this>
     */
    public function consentRecord(): BelongsTo
    {
        return $this->belongsTo(ConsentRecord::class);
    }

    /**
     * @return HasMany<TranscriptTurn, $this>
     */
    public function transcriptTurns(): HasMany
    {
        return $this->hasMany(TranscriptTurn::class);
    }
}
