<?php

use App\Enums\InterviewStatus;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\Interview;
use App\Models\Organization;
use App\Models\Position;
use App\Models\Recording;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function orgUser(): array
{
    $org = Organization::factory()->create(['retention_days' => 365]);
    $user = User::factory()->for($org)->create();

    return [$org, $user];
}

it('lets a recruiter create an interview and generates a consent link', function () {
    [$org, $user] = orgUser();
    $position = Position::factory()->for($org)->create();

    $this->actingAs($user)->post('/interviews', [
        'position_id' => $position->id,
        'candidate_name' => 'Juan Dela Cruz',
        'candidate_email' => 'juan@example.com',
    ])->assertRedirect();

    $interview = Interview::where('candidate_name', 'Juan Dela Cruz')->first();
    expect($interview)->not->toBeNull()
        ->and($interview->status)->toBe(InterviewStatus::Draft)
        ->and($interview->consent_token)->not->toBeNull();
});

it('forbids creating an interview against another org position', function () {
    [, $user] = orgUser();
    $otherPosition = Position::factory()->create(); // different org

    $this->actingAs($user)->post('/interviews', [
        'position_id' => $otherPosition->id,
        'candidate_name' => 'X',
    ])->assertSessionHasErrors('position_id');
});

it('serves the public consent page without auth', function () {
    $interview = Interview::factory()->create(['consent_token' => 'tok_'.str_repeat('a', 20), 'consent_token_expires_at' => now()->addDay()]);

    $this->get("/consent/{$interview->consent_token}")->assertOk();
});

it('records consent, transitions the interview, and logs it', function () {
    $interview = Interview::factory()->create([
        'status' => InterviewStatus::Draft,
        'consent_token' => 'tok_'.str_repeat('b', 20),
        'consent_token_expires_at' => now()->addDay(),
    ]);

    $this->post("/consent/{$interview->consent_token}", ['affirm' => true, 'locale' => 'tl'])
        ->assertRedirect();

    $consent = ConsentRecord::where('interview_id', $interview->id)->first();
    expect($consent)->not->toBeNull()
        ->and($consent->type->value)->toBe('granted')
        ->and($consent->method->value)->toBe('candidate_link')
        ->and($consent->locale)->toBe('tl')
        ->and($interview->fresh()->status)->toBe(InterviewStatus::Consented)
        ->and(AuditLog::where('action', 'consent.created')->where('subject_id', $interview->id)->exists())->toBeTrue();
});

it('rejects consent submission without the affirmation checkbox', function () {
    $interview = Interview::factory()->create(['consent_token' => 'tok_'.str_repeat('c', 20), 'consent_token_expires_at' => now()->addDay()]);

    $this->post("/consent/{$interview->consent_token}", ['affirm' => false, 'locale' => 'en'])
        ->assertSessionHasErrors('affirm');

    expect(ConsentRecord::where('interview_id', $interview->id)->exists())->toBeFalse();
});

it('returns 410 for an expired consent link', function () {
    $interview = Interview::factory()->create(['consent_token' => 'tok_'.str_repeat('d', 20), 'consent_token_expires_at' => now()->subDay()]);

    $this->get("/consent/{$interview->consent_token}")->assertStatus(410);
});

it('blocks a recording upload before consent is captured', function () {
    Storage::fake('local');
    [$org, $user] = orgUser();
    $interview = Interview::factory()->for($org)->create(['status' => InterviewStatus::Draft]);

    $this->actingAs($user)->post("/interviews/{$interview->id}/recordings", [
        'recording' => UploadedFile::fake()->create('interview.mp3', 100, 'audio/mpeg'),
    ])->assertSessionHas('error');

    expect(Recording::where('interview_id', $interview->id)->exists())->toBeFalse();
});

it('accepts a consent-gated upload and transitions to recorded', function () {
    Storage::fake('local');
    [$org, $user] = orgUser();
    $interview = Interview::factory()->for($org)->create(['status' => InterviewStatus::Draft]);
    ConsentRecord::factory()->create(['interview_id' => $interview->id, 'organization_id' => $org->id]);
    $interview->transitionTo(InterviewStatus::Consented);

    $this->actingAs($user)->post("/interviews/{$interview->id}/recordings", [
        'recording' => UploadedFile::fake()->create('interview.mp3', 200, 'audio/mpeg'),
    ])->assertRedirect();

    $recording = Recording::where('interview_id', $interview->id)->first();
    expect($recording)->not->toBeNull()
        ->and($recording->consent_record_id)->not->toBeNull()
        ->and($recording->checksum_sha256)->not->toBeNull()
        ->and($interview->fresh()->status)->toBe(InterviewStatus::Recorded);

    Storage::disk('local')->assertExists($recording->storage_key);
});

it('rejects an illegal status transition', function () {
    $interview = Interview::factory()->create(['status' => InterviewStatus::Draft]);

    // draft cannot jump straight to complete
    expect(fn () => $interview->transitionTo(InterviewStatus::Complete))
        ->toThrow(RuntimeException::class);
});
