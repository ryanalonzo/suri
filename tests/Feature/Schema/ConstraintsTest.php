<?php

use App\Enums\RubricStatus;
use App\Enums\SkillStatus;
use App\Models\Competency;
use App\Models\ConsentRecord;
use App\Models\Evaluation;
use App\Models\Recording;
use App\Models\Rubric;
use App\Models\SkillScore;
use Illuminate\Database\QueryException;

// The heart of fairness: untested <=> score IS NULL (DB CHECK).

test('an untested skill score cannot carry a numeric score', function () {
    $evaluation = Evaluation::factory()->create();

    expect(fn () => SkillScore::factory()->create([
        'evaluation_id' => $evaluation->id,
        'organization_id' => $evaluation->organization_id,
        'status' => SkillStatus::Untested,
        'score' => 4.0,
    ]))->toThrow(QueryException::class);
});

test('a verified skill score must have a numeric score', function () {
    $evaluation = Evaluation::factory()->create();

    expect(fn () => SkillScore::factory()->create([
        'evaluation_id' => $evaluation->id,
        'organization_id' => $evaluation->organization_id,
        'status' => SkillStatus::Verified,
        'score' => null,
    ]))->toThrow(QueryException::class);
});

test('an untested skill score with null score is valid and excluded from scoring', function () {
    $score = SkillScore::factory()->untested()->create();

    expect($score->score)->toBeNull()
        ->and($score->status)->toBe(SkillStatus::Untested);
});

test('a score outside 0-10 is rejected', function () {
    $evaluation = Evaluation::factory()->create();

    expect(fn () => SkillScore::factory()->create([
        'evaluation_id' => $evaluation->id,
        'organization_id' => $evaluation->organization_id,
        'status' => SkillStatus::Verified,
        'score' => 11,
    ]))->toThrow(QueryException::class);
});

// At most one live rubric version per competency (partial unique index).

test('a competency can have only one live rubric version', function () {
    $competency = Competency::factory()->create();
    Rubric::factory()->create([
        'competency_id' => $competency->id,
        'organization_id' => $competency->organization_id,
        'version' => 1,
        'status' => RubricStatus::Live,
    ]);

    expect(fn () => Rubric::factory()->create([
        'competency_id' => $competency->id,
        'organization_id' => $competency->organization_id,
        'version' => 2,
        'status' => RubricStatus::Live,
    ]))->toThrow(QueryException::class);
});

test('a competency may keep many non-live versions alongside one live', function () {
    $competency = Competency::factory()->create();
    Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $competency->organization_id, 'version' => 1, 'status' => RubricStatus::Live]);
    Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $competency->organization_id, 'version' => 2, 'status' => RubricStatus::Draft]);
    Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $competency->organization_id, 'version' => 3, 'status' => RubricStatus::ExpertReviewed]);

    expect($competency->rubrics()->count())->toBe(3);
});

// A recording cannot exist without consent (FK + restrictOnDelete = DB-enforced).

test('consent backing a recording cannot be deleted out from under it', function () {
    $recording = Recording::factory()->create();

    expect(fn () => ConsentRecord::where('id', $recording->consent_record_id)->delete())
        ->toThrow(QueryException::class);
});
