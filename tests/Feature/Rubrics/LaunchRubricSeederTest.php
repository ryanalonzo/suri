<?php

use App\Models\Position;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use Database\Seeders\LaunchRubricSeeder;

it('seeds the 5 launch + 3 demo rubrics as valid human-authored drafts', function () {
    $this->seed(LaunchRubricSeeder::class);

    $expected = [
        'AWS Cloud Engineer', 'Laravel Backend Developer', 'Senior PostgreSQL Engineer',
        'React Frontend Engineer', 'Vue Frontend Engineer',
        'Staff Accountant', 'HR Officer', 'Systems Analyst',
    ];

    foreach ($expected as $title) {
        expect(Position::where('title', $title)->exists())->toBeTrue("missing launch position: {$title}");
    }

    // Every seeded rubric is a human-authored draft awaiting in-UI review.
    expect(Rubric::count())->toBe(8)
        ->and(Rubric::where('status', 'draft')->where('source', 'human_authored')->count())->toBe(8)
        // Each must_verify competency drills to depth 3.
        ->and(RubricQuestion::where('depth_level', 3)->count())->toBe(8);
});

it('is idempotent', function () {
    $this->seed(LaunchRubricSeeder::class);
    $this->seed(LaunchRubricSeeder::class);

    expect(Position::count())->toBe(8)
        ->and(Rubric::count())->toBe(8);
});
