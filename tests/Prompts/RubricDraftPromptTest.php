<?php

use App\Prompts\RubricDraftPrompt;
use App\Services\Ai\FakeRubricDraftingProvider;
use App\Services\Rubrics\RubricDraftValidator;

/*
 * Golden tests for the RubricDraftPrompt output contract. These run against the
 * Fake provider and stored fixtures — no API key, no network — so CI stays
 * key-free (per the provider-abstraction rule). A prompt/contract change that
 * breaks these does not ship.
 */

uses()->group('prompts');

$jobPosts = [
    'postgres' => 'Senior PostgreSQL Engineer. Must diagnose and optimize slow queries on large production tables (100M+ rows), own database performance, design schemas, and tune indexes.',
    'laravel' => 'Laravel Backend Developer. Build and maintain REST APIs, write Eloquent queries, design queued jobs, and ensure test coverage with Pest. Experience with Redis and Horizon a plus.',
    'react' => 'Frontend Engineer (React). Build accessible React 19 components in TypeScript, manage state, optimize rendering performance, and collaborate on design systems.',
    'accountant' => 'Staff Accountant. Prepare financial statements, manage accounts payable/receivable, reconcile accounts, ensure compliance with BIR regulations, and support month-end close.',
    'hr_officer' => 'HR Officer. Manage end-to-end recruitment, conduct interviews, handle employee relations, administer benefits, and ensure labor-law compliance.',
];

it('produces schema- and semantics-valid drafts for sample job posts', function (string $jobPost) {
    $draft = (new FakeRubricDraftingProvider)->draft($jobPost, []);
    $errors = (new RubricDraftValidator)->validate($draft);

    expect($errors)->toBe([])
        ->and($draft['schema_version'])->toBe(RubricDraftPrompt::SCHEMA_VERSION);
})->with($jobPosts);

it('validates the expert-authored PostgreSQL exemplar fixture', function () {
    $draft = json_decode((string) file_get_contents(__DIR__.'/fixtures/postgres-query-optimization.json'), true);

    $errors = (new RubricDraftValidator)->validate($draft);

    expect($errors)->toBe([]);
});

it('every drafted question carries Taglish concept anchors', function () {
    $draft = (new FakeRubricDraftingProvider)->draft('Any role', []);

    $walk = function (array $node) use (&$walk): void {
        expect($node['expected_signals']['taglish_anchors'])->not->toBeEmpty();
        foreach ($node['follow_ups'] ?? [] as $child) {
            $walk($child);
        }
    };

    foreach ($draft['competencies'] as $competency) {
        foreach ($competency['questions'] as $root) {
            $walk($root);
        }
    }
});

it('every must_verify competency reaches depth 3', function () {
    $draft = (new FakeRubricDraftingProvider)->draft('Any role', []);

    $maxDepth = function (array $node) use (&$maxDepth): int {
        $max = (int) $node['depth_level'];
        foreach ($node['follow_ups'] ?? [] as $child) {
            $max = max($max, $maxDepth($child));
        }

        return $max;
    };

    foreach ($draft['competencies'] as $competency) {
        if ($competency['criticality'] !== 'must_verify') {
            continue;
        }
        $reached = 0;
        foreach ($competency['questions'] as $root) {
            $reached = max($reached, $maxDepth($root));
        }
        expect($reached)->toBeGreaterThanOrEqual(3);
    }
});

// ─── The validator must REJECT bad drafts (the regression net) ───

it('rejects a must_verify competency that does not reach depth 3', function () {
    $draft = (new FakeRubricDraftingProvider)->draft('x', []);
    // Truncate the must_verify competency's tree to depth 2.
    $draft['competencies'][0]['questions'][0]['follow_ups'][0]['follow_ups'] = [];

    $errors = (new RubricDraftValidator)->validate($draft);

    expect($errors)->not->toBeEmpty()
        ->and(implode(' ', $errors))->toContain('reaches depth 2');
});

it('rejects a question that probes a protected attribute', function () {
    $draft = (new FakeRubricDraftingProvider)->draft('x', []);
    $draft['competencies'][0]['questions'][0]['question_text'] = 'How old are you, and are you married with kids?';

    $errors = (new RubricDraftValidator)->validate($draft);

    expect(implode(' ', $errors))->toContain('protected attribute');
});

it('rejects anchors that are not exactly 2, 5, 8, 10', function () {
    $draft = (new FakeRubricDraftingProvider)->draft('x', []);
    $draft['competencies'][0]['rubric']['scoring_guide']['anchors'][0]['score'] = 3;

    $errors = (new RubricDraftValidator)->validate($draft);

    expect($errors)->not->toBeEmpty();
});

it('rejects duplicate competency slugs', function () {
    $draft = (new FakeRubricDraftingProvider)->draft('x', []);
    $draft['competencies'][1]['slug'] = $draft['competencies'][0]['slug'];

    $errors = (new RubricDraftValidator)->validate($draft);

    expect(implode(' ', $errors))->toContain('Duplicate competency slug');
});
