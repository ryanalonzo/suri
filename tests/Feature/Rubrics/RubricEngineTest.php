<?php

use App\Contracts\RubricDraftingProvider;
use App\Enums\RubricStatus;
use App\Jobs\DraftRubricJob;
use App\Models\AuditLog;
use App\Models\Competency;
use App\Models\Organization;
use App\Models\Position;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use App\Models\User;
use App\Services\Rubrics\RubricDraftPersister;
use App\Services\Rubrics\RubricDraftValidator;
use Illuminate\Support\Facades\Queue;

function recruiterFor(Organization $org): User
{
    return User::factory()->for($org)->create();
}

it('lets a recruiter create a position', function () {
    $org = Organization::factory()->create();
    $user = recruiterFor($org);

    $this->actingAs($user)->post('/positions', [
        'title' => 'Senior PostgreSQL Engineer',
        'description' => 'Owns DB performance.',
        'job_post' => 'Optimize slow queries on large tables.',
        'status' => 'open',
    ])->assertRedirect();

    $position = Position::where('title', 'Senior PostgreSQL Engineer')->first();
    expect($position)->not->toBeNull()
        ->and($position->organization_id)->toBe($org->id)
        ->and($position->created_by_user_id)->toBe($user->id);
});

it('forbids viewing a position from another organization', function () {
    $position = Position::factory()->create(); // org A
    $intruder = recruiterFor(Organization::factory()->create()); // org B

    $this->actingAs($intruder)->get("/positions/{$position->id}")->assertForbidden();
});

it('queues a rubric draft job from a pasted job post', function () {
    Queue::fake();
    $position = Position::factory()->create();
    $user = recruiterFor($position->organization);

    $jobPost = str_repeat('Optimize slow PostgreSQL queries on 100M-row tables. ', 3);

    $this->actingAs($user)->post("/positions/{$position->id}/draft-rubric", [
        'job_post' => $jobPost,
    ])->assertRedirect();

    Queue::assertPushed(DraftRubricJob::class);
    expect($position->fresh()->job_post)->toContain('Optimize slow PostgreSQL');
});

it('drafts, persists, and validates a rubric when the job runs', function () {
    $position = Position::factory()->create();

    (new DraftRubricJob($position->id, 'Optimize slow queries on large production tables and own DB performance.'))
        ->handle(
            app(RubricDraftingProvider::class),
            app(RubricDraftValidator::class),
            app(RubricDraftPersister::class),
        );

    expect($position->competencies()->count())->toBeGreaterThan(0)
        ->and(Rubric::where('organization_id', $position->organization_id)->where('status', RubricStatus::Draft->value)->exists())->toBeTrue()
        ->and($position->competencies()->first()->rubrics()->first()->source->value)->toBe('ai_drafted');
});

it('runs the review workflow draft -> expert_reviewed -> live in the UI', function () {
    $competency = Competency::factory()->create();
    $rubric = Rubric::factory()->create([
        'competency_id' => $competency->id,
        'organization_id' => $competency->organization_id,
        'status' => RubricStatus::Draft,
    ]);
    $user = recruiterFor($competency->organization);

    $this->actingAs($user)->post("/rubrics/{$rubric->id}/review")->assertRedirect();
    expect($rubric->fresh()->status)->toBe(RubricStatus::ExpertReviewed)
        ->and($rubric->fresh()->reviewed_by)->toBe($user->id);

    $this->actingAs($user)->post("/rubrics/{$rubric->id}/publish")->assertRedirect();
    expect($rubric->fresh()->status)->toBe(RubricStatus::Live);
});

it('publishing a new version archives the previously live version', function () {
    $competency = Competency::factory()->create();
    $org = $competency->organization_id;
    $v1 = Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $org, 'version' => 1, 'status' => RubricStatus::Live]);
    $v2 = Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $org, 'version' => 2, 'status' => RubricStatus::ExpertReviewed]);
    $user = recruiterFor($competency->organization);

    $this->actingAs($user)->post("/rubrics/{$v2->id}/publish")->assertRedirect();

    expect($v2->fresh()->status)->toBe(RubricStatus::Live)
        ->and($v1->fresh()->status)->toBe(RubricStatus::Archived);
});

it('forking a live rubric creates an editable v+1 draft with copied questions', function () {
    $competency = Competency::factory()->create();
    $live = Rubric::factory()->create([
        'competency_id' => $competency->id,
        'organization_id' => $competency->organization_id,
        'version' => 1,
        'status' => RubricStatus::Live,
    ]);
    RubricQuestion::factory()->create(['rubric_id' => $live->id, 'organization_id' => $live->organization_id, 'depth_level' => 1]);
    $user = recruiterFor($competency->organization);

    $this->actingAs($user)->post("/rubrics/{$live->id}/fork")->assertRedirect();

    $draft = Rubric::where('competency_id', $competency->id)->where('version', 2)->first();
    expect($draft)->not->toBeNull()
        ->and($draft->status)->toBe(RubricStatus::Draft)
        ->and($draft->parent_rubric_id)->toBe($live->id)
        ->and($draft->questions()->count())->toBe(1)
        ->and($live->fresh()->status)->toBe(RubricStatus::Live); // original untouched
});

it('records an audit log when a rubric is published', function () {
    $competency = Competency::factory()->create();
    $rubric = Rubric::factory()->create([
        'competency_id' => $competency->id,
        'organization_id' => $competency->organization_id,
        'status' => RubricStatus::ExpertReviewed,
    ]);
    $user = recruiterFor($competency->organization);

    $this->actingAs($user)->post("/rubrics/{$rubric->id}/publish");

    expect(AuditLog::where('action', 'rubric.published')->where('subject_id', $rubric->id)->exists())->toBeTrue();
});
