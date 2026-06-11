<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Drafts a rubric from a job post via an LLM. Mirrors the provider-abstraction
 * rule (CLAUDE.md): no vendor SDK call lives outside its provider class, so
 * switching vendors is a config change. The provider returns the raw decoded
 * JSON the model produced — validation/persistence happen downstream.
 */
interface RubricDraftingProvider
{
    /**
     * @param  array<string, mixed>  $context  e.g. position_title, notes
     * @return array<string, mixed> decoded JSON matching rubric-draft schema
     */
    public function draft(string $jobPost, array $context = []): array;
}
