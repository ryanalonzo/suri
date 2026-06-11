<?php

use App\Models\Competency;
use App\Models\Evaluation;
use App\Models\Evidence;
use App\Models\Interview;
use App\Models\Position;
use App\Models\Recording;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use App\Models\Scorecard;
use App\Models\SkillScore;
use App\Models\TranscriptTurn;

test('position owns competencies and interviews', function () {
    $position = Position::factory()->create();
    Competency::factory()->count(2)->create(['position_id' => $position->id, 'organization_id' => $position->organization_id]);
    Interview::factory()->create(['position_id' => $position->id, 'organization_id' => $position->organization_id]);

    expect($position->competencies)->toHaveCount(2)
        ->and($position->interviews)->toHaveCount(1)
        ->and($position->organization)->not->toBeNull();
});

test('competency owns versioned rubrics', function () {
    $competency = Competency::factory()->create();
    Rubric::factory()->create(['competency_id' => $competency->id, 'organization_id' => $competency->organization_id]);

    expect($competency->rubrics)->toHaveCount(1)
        ->and($competency->rubrics->first()->competency->id)->toBe($competency->id);
});

test('rubric question drill-down tree is self-referential', function () {
    $rubric = Rubric::factory()->create();
    $root = RubricQuestion::factory()->create([
        'rubric_id' => $rubric->id,
        'organization_id' => $rubric->organization_id,
        'depth_level' => 1,
    ]);
    $child = RubricQuestion::factory()->create([
        'rubric_id' => $rubric->id,
        'organization_id' => $rubric->organization_id,
        'parent_question_id' => $root->id,
        'depth_level' => 2,
    ]);

    expect($root->children)->toHaveCount(1)
        ->and($child->parent->id)->toBe($root->id);
});

test('evaluation aggregates skill scores, scorecard, and evidence', function () {
    $evaluation = Evaluation::factory()->create();
    $score = SkillScore::factory()->create(['evaluation_id' => $evaluation->id, 'organization_id' => $evaluation->organization_id]);
    Evidence::factory()->create(['skill_score_id' => $score->id, 'organization_id' => $score->organization_id]);
    Scorecard::factory()->create(['evaluation_id' => $evaluation->id, 'organization_id' => $evaluation->organization_id]);

    expect($evaluation->skillScores)->toHaveCount(1)
        ->and($evaluation->scorecard)->not->toBeNull()
        ->and($score->evidence)->toHaveCount(1)
        ->and($score->evidence->first()->transcriptTurn)->not->toBeNull();
});

test('interview chain links recordings, transcript turns, and consent', function () {
    $interview = Interview::factory()->create();
    Recording::factory()->create(['interview_id' => $interview->id, 'organization_id' => $interview->organization_id]);
    TranscriptTurn::factory()->create(['interview_id' => $interview->id, 'organization_id' => $interview->organization_id]);

    expect($interview->recordings)->toHaveCount(1)
        ->and($interview->transcriptTurns)->toHaveCount(1);
});
