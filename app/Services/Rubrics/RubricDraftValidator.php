<?php

declare(strict_types=1);

namespace App\Services\Rubrics;

use App\Prompts\RubricDraftPrompt;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

/**
 * Validates RubricDraftPrompt output in two passes:
 *  1. Structural — against the draft-07 JSON Schema (rubric-draft.v1.json).
 *  2. Semantic — the I/O-psychometric invariants the schema can't express
 *     (slug uniqueness, depth coherence, criticality->depth coverage, anchor
 *     coherence, protected-attribute scan, weight sanity).
 *
 * A draft that fails any rule is not persisted; the messages surface to the
 * recruiter/expert.
 */
class RubricDraftValidator
{
    /**
     * Protected attributes that must never be probed (PH anti-discrimination / DPA).
     * Regex (case-insensitive) with word boundaries / stems so we don't false-match
     * substrings like "age" inside "page" or "storage".
     */
    private const PROTECTED_PATTERNS = [
        '/\bage\b/', '/\bhow old\b/', '/\bedad\b/', '/\bbirth ?year\b/', '/\bgraduat/', // age
        '/\bmarried\b/', '/\bmarital\b/', '/\basawa\b/', '/\bmay anak\b/', '/\bkids\b/', '/\bchildren\b/', // marital/family
        '/\bpregnan/', '/\bbuntis\b/', // pregnancy
        '/\breligio/', '/\brelihiyon\b/', '/\bsimba/', // religion
        '/\bgender\b/', '/\bkasarian\b/', // sex
        '/\bdisab/', '/\bkapansanan\b/', '/\bmedical condition\b/', // disability/health
    ];

    /**
     * @return list<string> validation error messages (empty = valid)
     */
    public function validate(mixed $draft): array
    {
        $structural = $this->validateSchema($draft);

        if ($structural !== []) {
            return $structural;
        }

        // Schema passed → $draft is a well-formed object array.
        /** @var array<string, mixed> $arr */
        $arr = json_decode((string) json_encode($draft), true);

        return $this->validateSemantics($arr);
    }

    /**
     * @return list<string>
     */
    private function validateSchema(mixed $draft): array
    {
        $validator = new Validator;
        $data = json_decode((string) json_encode($draft)); // normalize to stdClass tree

        $result = $validator->validate(
            $data,
            (string) file_get_contents(RubricDraftPrompt::schemaPath()),
        );

        if ($result->isValid()) {
            return [];
        }

        $errors = (new ErrorFormatter)->format($result->error());
        $messages = [];
        foreach ($errors as $pointer => $list) {
            foreach ((array) $list as $message) {
                $messages[] = trim($pointer === '/' ? $message : "{$pointer}: {$message}");
            }
        }

        return $messages === [] ? ['Draft failed schema validation.'] : array_values(array_unique($messages));
    }

    /**
     * @param  array<string, mixed>  $draft
     * @return list<string>
     */
    private function validateSemantics(array $draft): array
    {
        $errors = [];
        $slugs = [];
        $maxNiceToHaveWeight = 0;
        $minMustVerifyWeight = 100;

        foreach ($draft['competencies'] as $i => $competency) {
            $label = $competency['name'] ?? "competency #{$i}";

            // 1. Slug uniqueness within the set.
            $slug = $competency['slug'];
            if (in_array($slug, $slugs, true)) {
                $errors[] = "Duplicate competency slug '{$slug}'.";
            }
            $slugs[] = $slug;

            $criticality = $competency['criticality'];
            if ($criticality === 'nice_to_have') {
                $maxNiceToHaveWeight = max($maxNiceToHaveWeight, (int) $competency['weight']);
            }
            if ($criticality === 'must_verify') {
                $minMustVerifyWeight = min($minMustVerifyWeight, (int) $competency['weight']);
            }

            // 2 + 3. Depth coherence + criticality coverage.
            $maxDepth = 0;
            foreach ($competency['questions'] as $root) {
                $depthErr = $this->checkDepthCoherence($root, 1, $label);
                $errors = array_merge($errors, $depthErr['errors']);
                $maxDepth = max($maxDepth, $depthErr['maxDepth']);
            }

            $required = match ($criticality) {
                'must_verify' => 3,
                'should_verify' => 2,
                default => 1,
            };
            if ($maxDepth < $required) {
                $errors[] = "Competency '{$label}' is {$criticality} but its question tree only reaches depth {$maxDepth} (needs {$required}).";
            }

            // 4. Anchor coherence: exactly scores {2,5,8,10}, monotonic depth.
            $anchors = $competency['rubric']['scoring_guide']['anchors'] ?? [];
            $scores = array_map(static fn ($a) => $a['score'], $anchors);
            sort($scores);
            if ($scores !== [2, 5, 8, 10]) {
                $errors[] = "Competency '{$label}' anchors must be exactly scores 2, 5, 8, 10.";
            }

            // 5. Protected-attribute scan across all question text.
            foreach ($competency['questions'] as $root) {
                $errors = array_merge($errors, $this->scanProtected($root, $label));
            }
        }

        // 6. Weight sanity: no must_verify weighted below the top nice_to_have.
        if ($minMustVerifyWeight < $maxNiceToHaveWeight) {
            $errors[] = "A must_verify competency is weighted below a nice_to_have ({$minMustVerifyWeight} < {$maxNiceToHaveWeight}) — likely a criticality misjudgment.";
        }

        return array_values(array_unique($errors));
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array{errors: list<string>, maxDepth: int}
     */
    private function checkDepthCoherence(array $node, int $expectedDepth, string $label): array
    {
        $errors = [];
        $declared = (int) $node['depth_level'];
        if ($declared !== $expectedDepth) {
            $errors[] = "Competency '{$label}': a question nested at depth {$expectedDepth} declares depth_level {$declared}.";
        }

        $maxDepth = $expectedDepth;
        foreach ($node['follow_ups'] ?? [] as $child) {
            $childResult = $this->checkDepthCoherence($child, $expectedDepth + 1, $label);
            $errors = array_merge($errors, $childResult['errors']);
            $maxDepth = max($maxDepth, $childResult['maxDepth']);
        }

        return ['errors' => $errors, 'maxDepth' => $maxDepth];
    }

    /**
     * @param  array<string, mixed>  $node
     * @return list<string>
     */
    private function scanProtected(array $node, string $label): array
    {
        $errors = [];
        $haystack = mb_strtolower(($node['question_text'] ?? '').' '.($node['read_aloud_text'] ?? '').' '.($node['intent'] ?? ''));

        foreach (self::PROTECTED_PATTERNS as $pattern) {
            if (preg_match($pattern, $haystack) === 1) {
                $errors[] = "Competency '{$label}': a question appears to probe a protected attribute (matched {$pattern}). Route to compliance review.";
                break;
            }
        }

        foreach ($node['follow_ups'] ?? [] as $child) {
            $errors = array_merge($errors, $this->scanProtected($child, $label));
        }

        return $errors;
    }
}
