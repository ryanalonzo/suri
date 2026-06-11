<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\RubricDraftingProvider;
use App\Models\Position;
use App\Services\Rubrics\RubricDraftPersister;
use App\Services\Rubrics\RubricDraftValidator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

/**
 * Drafts a rubric for a position from its job post — queued, never synchronous in
 * a request (CLAUDE.md: queue everything AI). Drafts are written as draft/
 * ai_drafted for expert review. Failures surface via the position's draft state.
 */
class DraftRubricJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly int $positionId,
        public readonly string $jobPost,
    ) {}

    public function handle(
        RubricDraftingProvider $provider,
        RubricDraftValidator $validator,
        RubricDraftPersister $persister,
    ): void {
        $position = Position::findOrFail($this->positionId);

        $draft = $provider->draft($this->jobPost, ['position_title' => $position->title]);

        $errors = $validator->validate($draft);
        if ($errors !== []) {
            // Do not persist an invalid draft. Surface for retry/expert attention.
            throw new RuntimeException('Rubric draft failed validation: '.implode('; ', array_slice($errors, 0, 5)));
        }

        $persister->persist($position, $draft);
    }
}
