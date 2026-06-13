<?php

namespace App\Models;

use App\Enums\ConsentType;
use App\Enums\InterviewMode;
use App\Enums\InterviewStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\InterviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Interview extends Model
{
    /** @use HasFactory<InterviewFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'position_id',
        'owner_user_id',
        'candidate_name',
        'candidate_email',
        'mode',
        'status',
        'consent_token',
        'consent_token_expires_at',
        'scheduled_at',
        'completed_at',
    ];

    /**
     * Allowed forward transitions of the interview lifecycle. Enforced by
     * transitionTo(); the happy path is draft -> consented -> recorded ->
     * transcribing -> evaluating -> complete. Any state can be archived; AI
     * stages can fail.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        'draft' => ['consented', 'archived'],
        'consented' => ['recorded', 'archived'],
        'recorded' => ['transcribing', 'archived', 'failed'],
        'transcribing' => ['evaluating', 'failed', 'archived'],
        'evaluating' => ['complete', 'failed', 'archived'],
        'complete' => ['archived'],
        'failed' => ['recorded', 'archived'],
        'archived' => [],
    ];

    protected function casts(): array
    {
        return [
            'mode' => InterviewMode::class,
            'status' => InterviewStatus::class,
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'consent_token_expires_at' => 'datetime',
        ];
    }

    public function canTransitionTo(InterviewStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$this->status->value] ?? [], true);
    }

    /**
     * Move to a new status, enforcing the allowed transitions.
     *
     * @throws \RuntimeException on an illegal transition
     */
    public function transitionTo(InterviewStatus $to): self
    {
        if (! $this->canTransitionTo($to)) {
            throw new \RuntimeException("Illegal interview transition: {$this->status->value} -> {$to->value}.");
        }

        $this->status = $to;
        $this->save();

        return $this;
    }

    public function hasConsent(): bool
    {
        return $this->consentRecord()->where('type', ConsentType::Granted->value)->exists();
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @return HasOne<ConsentRecord, $this>
     */
    public function consentRecord(): HasOne
    {
        return $this->hasOne(ConsentRecord::class);
    }

    /**
     * @return HasMany<Recording, $this>
     */
    public function recordings(): HasMany
    {
        return $this->hasMany(Recording::class);
    }

    /**
     * @return HasMany<TranscriptTurn, $this>
     */
    public function transcriptTurns(): HasMany
    {
        return $this->hasMany(TranscriptTurn::class);
    }

    /**
     * @return HasMany<Evaluation, $this>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }
}
