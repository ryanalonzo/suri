<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\RubricDraftingProvider;
use App\Prompts\RubricDraftPrompt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Anthropic Claude implementation of rubric drafting. The only place the
 * Anthropic API is called for drafting (provider-abstraction rule). The stable
 * system block is sent with cache_control so the large standards/schema payload
 * is prompt-cached across requests (structural to unit economics, CLAUDE.md).
 */
class AnthropicRubricDraftingProvider implements RubricDraftingProvider
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function draft(string $jobPost, array $context = []): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('ANTHROPIC_API_KEY is not configured.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(120)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 8192,
            'system' => [[
                'type' => 'text',
                'text' => RubricDraftPrompt::system(),
                'cache_control' => ['type' => 'ephemeral'],
            ]],
            'messages' => [[
                'role' => 'user',
                'content' => RubricDraftPrompt::user($jobPost, $context),
            ]],
        ])->throw();

        $text = $response->json('content.0.text');

        if (! is_string($text) || $text === '') {
            throw new RuntimeException('Anthropic returned an empty rubric draft.');
        }

        return $this->decode($text);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $text): array
    {
        // Defensive: strip ```json fences if the model added them despite instructions.
        $text = trim($text);
        $text = (string) preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text);

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Anthropic rubric draft was not valid JSON.');
        }

        return $decoded;
    }
}
