<?php

use App\Models\AuditLog;
use App\Models\Competency;
use App\Models\ConsentRecord;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Interview;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\Position;
use App\Models\ProcessAudit;
use App\Models\Recording;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use App\Models\Scorecard;
use App\Models\SkillScore;
use App\Models\TranscriptTurn;
use Illuminate\Database\QueryException;

// Tenancy invariant: a child's organization_id must equal its parent's. Drift is a
// cross-tenant leak vector. We build a full graph from one org and assert no drift.

test('the full domain graph stays within one organization', function () {
    $position = Position::factory()->create();
    $org = $position->organization_id;

    $competency = Competency::factory()->create(['position_id' => $position->id, 'organization_id' => $org]);
    $rubric = Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $org]);
    $question = RubricQuestion::factory()->create(['rubric_id' => $rubric->id, 'organization_id' => $org]);
    $interview = Interview::factory()->create(['position_id' => $position->id, 'organization_id' => $org]);
    $recording = Recording::factory()->create(['interview_id' => $interview->id, 'organization_id' => $org]);
    $turn = TranscriptTurn::factory()->create(['interview_id' => $interview->id, 'organization_id' => $org]);
    $evaluation = Evaluation::factory()->create(['interview_id' => $interview->id, 'organization_id' => $org]);
    $score = SkillScore::factory()->create(['evaluation_id' => $evaluation->id, 'organization_id' => $org]);
    $evidence = Evidence::factory()->create(['skill_score_id' => $score->id, 'organization_id' => $org]);
    $scorecard = Scorecard::factory()->create(['evaluation_id' => $evaluation->id, 'organization_id' => $org]);

    foreach ([$competency, $rubric, $question, $interview, $recording, $turn, $evaluation, $score, $evidence, $scorecard] as $model) {
        expect($model->organization_id)->toBe($org);
    }

    // Cross-reference FKs also share the org.
    expect($score->competency->organization_id)->toBe($org)
        ->and($evidence->transcriptTurn->organization_id)->toBe($org)
        ->and($recording->consentRecord->organization_id)->toBe($org);
});

test('forOrganization scope filters by tenant', function () {
    $a = Position::factory()->create();
    $b = Position::factory()->create();

    $results = Position::forOrganization($a->organization_id)->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($a->id);
});

test('audit logs are append-only at the database layer', function () {
    $log = AuditLog::factory()->create();

    expect(fn () => AuditLog::query()->where('id', $log->id)->update(['action' => 'recording.read']))
        ->toThrow(QueryException::class);
    expect(fn () => AuditLog::query()->where('id', $log->id)->delete())
        ->toThrow(QueryException::class);
});

test('every domain table has a working factory', function () {
    $models = [
        Organization::class, Invitation::class, Position::class,
        Competency::class, Rubric::class, RubricQuestion::class,
        Interview::class, ConsentRecord::class, Recording::class,
        TranscriptTurn::class, Evaluation::class, SkillScore::class,
        Evidence::class, Scorecard::class, ProcessAudit::class,
        AuditLog::class,
    ];

    foreach ($models as $model) {
        expect($model::factory()->create())->toBeInstanceOf($model);
    }
});
