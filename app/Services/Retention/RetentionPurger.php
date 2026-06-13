<?php

declare(strict_types=1);

namespace App\Services\Retention;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Interview;
use App\Models\Organization;
use App\Models\ProcessAudit;
use App\Models\Recording;
use App\Models\Scorecard;
use App\Models\SkillScore;
use App\Models\TranscriptTurn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Enforces RA 10173 retention: candidate audio + transcripts + all derived data
 * are REALLY deleted once past the org's retention window. Deletion is a hard
 * delete (DB FK cascade from the interview), plus removal of the storage objects.
 * consent_records and audit_logs deliberately survive (append-only, no PII /
 * transcript content) — the purge itself is logged.
 *
 * Legal-hold and per-interview retention overrides (Phase 2 note D3) are deferred.
 */
class RetentionPurger
{
    /**
     * Purge every interview whose candidate data has aged past its org's retention.
     *
     * @return array{interviews: int, recordings: int}
     */
    public function purgeExpired(): array
    {
        $interviews = 0;
        $recordings = 0;

        Organization::query()->each(function (Organization $org) use (&$interviews, &$recordings): void {
            $cutoff = now()->subDays($org->effectiveRetentionDays());

            Interview::query()
                ->where('organization_id', $org->id)
                ->where('created_at', '<', $cutoff)
                ->whereHas('recordings') // only interviews that actually hold candidate audio
                ->with(['recordings', 'consentRecord'])
                ->each(function (Interview $interview) use (&$interviews, &$recordings): void {
                    $recordings += $this->purgeInterview($interview);
                    $interviews++;
                });
        });

        return ['interviews' => $interviews, 'recordings' => $recordings];
    }

    /**
     * Real-delete one interview's candidate data. Returns the number of recordings purged.
     *
     * Deletion is ordered explicitly (deepest children first) rather than left to
     * FK cascade, because evidence -> transcript_turn is restrictOnDelete (a guard
     * for normal operation). This is the compliance "purge ordering" requirement.
     */
    public function purgeInterview(Interview $interview): int
    {
        $recordings = $interview->recordings;
        $count = $recordings->count();

        // 1. Delete the audio objects from storage (and any consent affirmation audio — note D6).
        foreach ($recordings as $recording) {
            Storage::disk($recording->storage_disk)->delete($recording->storage_key);
        }
        $affirmation = $interview->consentRecord?->affirmation_ref;
        if ($affirmation !== null) {
            Storage::disk((string) config('suri.storage.disk'))->delete($affirmation);
        }

        DB::transaction(function () use ($interview, $count): void {
            $orgId = $interview->organization_id;
            $interviewId = $interview->id;

            $evaluationIds = Evaluation::where('interview_id', $interviewId)->pluck('id');
            $skillScoreIds = SkillScore::whereIn('evaluation_id', $evaluationIds)->pluck('id');

            // Deepest children first so restrictOnDelete FKs are satisfied.
            Evidence::whereIn('skill_score_id', $skillScoreIds)->delete();
            SkillScore::whereIn('evaluation_id', $evaluationIds)->delete();
            Scorecard::whereIn('evaluation_id', $evaluationIds)->delete();
            ProcessAudit::whereIn('evaluation_id', $evaluationIds)->delete();
            Evaluation::whereIn('id', $evaluationIds)->delete();
            TranscriptTurn::where('interview_id', $interviewId)->delete();
            Recording::where('interview_id', $interviewId)->delete();

            // Now only consent_records remains (interview_id -> NULL on delete, allowed
            // by the refined immutability trigger); consent survives the purge.
            $interview->forceDelete();

            // Log the purge — metadata only, never PII / transcript content.
            AuditLog::create([
                'organization_id' => $orgId,
                'action' => AuditAction::CandidateDataPurged,
                'subject_type' => Interview::class,
                'subject_id' => $interviewId,
                'context' => ['reason' => 'retention_expired', 'recordings' => $count],
            ]);
        });

        return $count;
    }
}
