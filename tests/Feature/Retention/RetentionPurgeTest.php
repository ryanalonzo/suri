<?php

use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Interview;
use App\Models\Organization;
use App\Models\Recording;
use App\Models\Scorecard;
use App\Models\SkillScore;
use App\Models\TranscriptTurn;
use App\Services\Retention\RetentionPurger;
use Illuminate\Support\Facades\Storage;

/**
 * Builds a full candidate-data chain for one interview and returns it.
 */
function seedInterviewChain(Organization $org): Interview
{
    $interview = Interview::factory()->for($org)->create();
    $consent = ConsentRecord::factory()->create(['interview_id' => $interview->id, 'organization_id' => $org->id]);
    $recording = Recording::factory()->create([
        'interview_id' => $interview->id,
        'organization_id' => $org->id,
        'consent_record_id' => $consent->id,
        'storage_disk' => 'local',
        'storage_key' => "recordings/{$org->id}/{$interview->id}/audio.m4a",
    ]);
    Storage::disk('local')->put($recording->storage_key, 'fake-audio-bytes');

    TranscriptTurn::factory()->count(3)->create(['interview_id' => $interview->id, 'organization_id' => $org->id, 'recording_id' => $recording->id]);
    $evaluation = Evaluation::factory()->create(['interview_id' => $interview->id, 'organization_id' => $org->id]);
    $score = SkillScore::factory()->create(['evaluation_id' => $evaluation->id, 'organization_id' => $org->id]);
    Evidence::factory()->create(['skill_score_id' => $score->id, 'organization_id' => $org->id]);
    Scorecard::factory()->create(['evaluation_id' => $evaluation->id, 'organization_id' => $org->id]);

    return $interview;
}

it('real-deletes expired candidate data but keeps consent and logs the purge', function () {
    Storage::fake('local');
    $org = Organization::factory()->create(['retention_days' => 365]);
    $interview = seedInterviewChain($org);
    $key = $interview->recordings()->first()->storage_key;

    // Time-travel past the retention window.
    $this->travel(400)->days();
    $result = app(RetentionPurger::class)->purgeExpired();
    $this->travelBack();

    expect($result['interviews'])->toBe(1)
        ->and($result['recordings'])->toBe(1)
        // Candidate-data chain is really gone (hard delete + FK cascade).
        ->and(Interview::withTrashed()->whereKey($interview->id)->exists())->toBeFalse()
        ->and(Recording::where('interview_id', $interview->id)->exists())->toBeFalse()
        ->and(TranscriptTurn::where('interview_id', $interview->id)->exists())->toBeFalse()
        ->and(Evaluation::where('interview_id', $interview->id)->exists())->toBeFalse()
        ->and(Scorecard::count())->toBe(0)
        ->and(Evidence::count())->toBe(0);

    // Storage object deleted.
    Storage::disk('local')->assertMissing($key);

    // Consent record survives (interview_id nulled), audit log written.
    $consent = ConsentRecord::where('organization_id', $org->id)->first();
    expect($consent)->not->toBeNull()
        ->and($consent->interview_id)->toBeNull()
        ->and(AuditLog::where('action', 'candidate_data.purged')->exists())->toBeTrue();
});

it('does not purge interviews still within the retention window', function () {
    Storage::fake('local');
    $org = Organization::factory()->create(['retention_days' => 365]);
    $interview = seedInterviewChain($org);

    // Only 30 days pass — well within 365-day retention.
    $this->travel(30)->days();
    $result = app(RetentionPurger::class)->purgeExpired();
    $this->travelBack();

    expect($result['interviews'])->toBe(0)
        ->and(Interview::whereKey($interview->id)->exists())->toBeTrue()
        ->and(Recording::where('interview_id', $interview->id)->exists())->toBeTrue();
});

it('runs via the artisan command', function () {
    Storage::fake('local');
    $org = Organization::factory()->create(['retention_days' => 30]);
    seedInterviewChain($org);

    $this->travel(60)->days();
    $this->artisan('suri:purge-recordings')->assertSuccessful();
    $this->travelBack();

    expect(Recording::count())->toBe(0);
});
