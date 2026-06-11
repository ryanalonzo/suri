<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\RubricDraftingProvider;
use App\Prompts\RubricDraftPrompt;
use Illuminate\Support\Str;

/**
 * Deterministic, schema-valid rubric draft — no network, no API key. Used in
 * tests and in local dev when no ANTHROPIC key is configured, so the full
 * draft -> review -> live flow is exercisable without burning tokens.
 */
class FakeRubricDraftingProvider implements RubricDraftingProvider
{
    public function draft(string $jobPost, array $context = []): array
    {
        $ref = 'Job post: '.Str::limit(trim($jobPost) ?: 'role responsibilities', 120);

        return [
            'schema_version' => RubricDraftPrompt::SCHEMA_VERSION,
            'competencies' => [
                $this->competency('Core technical skill', 'must_verify', 90, $ref, 3),
                $this->competency('Supporting practice', 'should_verify', 60, $ref, 2),
                $this->competency('Adjacent knowledge', 'nice_to_have', 30, $ref, 2),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function competency(string $name, string $criticality, int $weight, string $ref, int $maxDepth): array
    {
        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => "Whether the candidate can actually perform: {$name}, demonstrated at method and judgment level.",
            'criticality' => $criticality,
            'weight' => $weight,
            'job_post_reference' => $ref,
            'rubric' => [
                'scoring_guide' => [
                    'scale_min' => 0,
                    'scale_max' => 10,
                    'anchors' => [
                        ['score' => 2, 'depth' => 1, 'behavior' => 'Asserts familiarity but names no concrete tool or method even after a follow-up.'],
                        ['score' => 5, 'depth' => 2, 'behavior' => 'Names a correct method and describes the steps, but discusses no tradeoffs or failure modes.'],
                        ['score' => 8, 'depth' => 3, 'behavior' => 'Method plus at least one correct tradeoff or failure mode tied to a concrete condition.'],
                        ['score' => 10, 'depth' => 3, 'behavior' => 'Method, multiple tradeoffs and failure modes with conditions, and a consistent specific example.'],
                    ],
                ],
                'model_answers' => [
                    'level_1' => 'A bare claim that they can do this, with no method.',
                    'level_2' => 'Names the correct approach and walks through the steps accurately.',
                    'level_3' => 'Explains when the approach fails, the tradeoffs involved, and gives a concrete example with specifics.',
                ],
            ],
            'questions' => [
                $this->question(1, $name, $maxDepth),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function question(int $depth, string $topic, int $maxDepth): array
    {
        $node = [
            'depth_level' => $depth,
            'question_text' => "At depth {$depth}, how do you approach {$topic}?",
            'read_aloud_text' => "Can you walk me through how you handle {$topic}?",
            'intent' => "Probe depth-{$depth} understanding of {$topic} (claim -> method -> judgment).",
            'trigger_condition' => $depth === 1 ? null : 'Candidate answered the prior level but has not yet shown the next level of depth.',
            'expected_signals' => [
                'concepts' => ['names the correct concept', 'reasons about the situation'],
                'methods' => ['uses the right tool/method'],
                'taglish_anchors' => ['ganito ko ginagawa', 'tinitignan ko muna bago ako kumilos'],
            ],
            'red_flags' => [
                'bluff_markers' => ['buzzwords with no method', 'restates the question'],
                'wrong_methods' => ['applies an irrelevant technique'],
                'evasions' => ['"it depends" with no conditions', 'deflects to the team'],
            ],
            'model_answer' => [
                'summary' => "A depth-{$depth} answer for {$topic}: concrete and correct, not just confident.",
                'must_mention' => ['the correct method', 'why it works here'],
            ],
        ];

        if ($depth === 1) {
            $node['follow_ups'] = [$this->question(2, $topic, $maxDepth)];
        } elseif ($depth < $maxDepth) {
            $node['follow_ups'] = [$this->question($depth + 1, $topic, $maxDepth)];
        }

        return $node;
    }
}
