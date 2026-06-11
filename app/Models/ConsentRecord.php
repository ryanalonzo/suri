<?php

namespace App\Models;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ConsentRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Immutable, hash-chained consent record (RA 10173). The chain is per-organization:
 * each record's hash = sha256(prev_hash || canonical_payload). Mutation/deletion is
 * blocked both here (model layer) and by a DB trigger (the real guarantee).
 */
class ConsentRecord extends Model
{
    /** @use HasFactory<ConsentRecordFactory> */
    use BelongsToOrganization, HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'organization_id',
        'interview_id',
        'type',
        'supersedes_consent_record_id',
        'method',
        'candidate_name',
        'candidate_email',
        'consent_text_version',
        'locale',
        'ip_address',
        'user_agent',
        'affirmation_ref',
        'consented_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ConsentType::class,
            'method' => ConsentMethod::class,
            'payload' => 'array',
            'sequence' => 'integer',
            'consented_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Compute the chain link before insert. The lock + the unique
        // (organization_id, sequence) index together prevent chain forks under
        // concurrency (the unique index is the backstop that turns a race into a
        // retryable error rather than a silent fork).
        static::creating(function (ConsentRecord $record): void {
            if ($record->consented_at === null) {
                $record->consented_at = now();
            }

            DB::transaction(function () use ($record): void {
                $last = static::query()
                    ->where('organization_id', $record->organization_id)
                    ->lockForUpdate()
                    ->orderByDesc('sequence')
                    ->first();

                $record->sequence = $last ? $last->sequence + 1 : 1;
                $record->prev_hash = $last?->hash;

                $canonical = $record->canonicalPayload();
                $record->payload = $canonical;
                $record->hash = hash('sha256', (string) $record->prev_hash.static::encodeCanonical($canonical));
            });
        });

        // Model-layer immutability. The DB trigger is the authoritative guard.
        static::updating(fn () => throw new RuntimeException('Consent records are immutable.'));
        static::deleting(fn () => throw new RuntimeException('Consent records cannot be deleted.'));
    }

    /**
     * The legally meaningful fields, in a stable order, that get hashed.
     *
     * @return array<string, mixed>
     */
    public function canonicalPayload(): array
    {
        return [
            'organization_id' => $this->organization_id,
            'interview_id' => $this->interview_id,
            'type' => $this->type instanceof ConsentType ? $this->type->value : $this->type,
            'supersedes_consent_record_id' => $this->supersedes_consent_record_id,
            'method' => $this->method instanceof ConsentMethod ? $this->method->value : $this->method,
            'candidate_name' => $this->candidate_name,
            'candidate_email' => $this->candidate_email,
            'consent_text_version' => $this->consent_text_version,
            'locale' => $this->locale,
            'consented_at' => $this->consented_at?->toIso8601String(),
            'sequence' => $this->sequence,
            'prev_hash' => $this->prev_hash,
        ];
    }

    /**
     * Recompute this record's hash from its stored payload — for chain verification.
     */
    public function computeHash(): string
    {
        return hash('sha256', (string) $this->prev_hash.static::encodeCanonical($this->payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected static function encodeCanonical(array $payload): string
    {
        ksort($payload);

        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * Record a withdrawal of this consent grant — a new append-only event in the
     * same chain (never a mutation). Lawful processing already done stands; this
     * stops future processing and should enqueue the erasure path (Phase 4).
     */
    public function withdraw(array $overrides = []): self
    {
        return static::create(array_merge([
            'organization_id' => $this->organization_id,
            'interview_id' => $this->interview_id,
            'type' => ConsentType::Withdrawn,
            'supersedes_consent_record_id' => $this->id,
            'method' => $this->method,
            'candidate_name' => $this->candidate_name,
            'candidate_email' => $this->candidate_email,
            'consent_text_version' => $this->consent_text_version,
            'locale' => $this->locale,
        ], $overrides));
    }

    public function isWithdrawal(): bool
    {
        return $this->type === ConsentType::Withdrawn;
    }

    /**
     * @return BelongsTo<Interview, $this>
     */
    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    /**
     * The prior consent record this event supersedes (e.g. the grant a withdrawal revokes).
     *
     * @return BelongsTo<ConsentRecord, $this>
     */
    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(ConsentRecord::class, 'supersedes_consent_record_id');
    }
}
