<?php

declare(strict_types=1);

namespace App\Prompts;

/**
 * RubricDraftPrompt — turns a pasted job post into a draft rubric (competencies +
 * BARS scoring guide + drill-down question trees) as schema-validated JSON.
 *
 * Designed with interview-science-expert. Output conforms to
 * app/Prompts/Schemas/rubric-draft.v1.json and maps onto the competencies /
 * rubrics / rubric_questions tables. Prompt changes are CODE changes: bump
 * VERSION, re-baseline the golden fixtures in tests/Prompts, and add a changelog
 * entry below.
 *
 * The system() block is structural/stable (prompt-cached across all orgs); the
 * user() block carries the per-request job post.
 *
 * CHANGELOG
 *  - v1 (2026-06-11): Initial. Depth-not-delivery doctrine, Taglish signal
 *    anchors, BARS anchors as observable behavior, protected-attribute
 *    prohibition, content-validity tracing via job_post_reference.
 */
final class RubricDraftPrompt
{
    public const VERSION = 'RubricDraftPrompt@v1';

    public const SCHEMA_VERSION = 'rubric-draft.v1';

    public static function schemaPath(): string
    {
        return __DIR__.'/Schemas/rubric-draft.v1.json';
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return json_decode((string) file_get_contents(self::schemaPath()), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * The stable, prompt-cacheable system instructions. Includes the doctrine,
     * fairness rules, authoring standards, and the output contract.
     */
    public static function system(): string
    {
        $schema = (string) file_get_contents(self::schemaPath());

        return <<<PROMPT
        You are an industrial/organizational-psychology rubric drafting engine for SURI,
        a structured-interview platform. You produce DRAFTS for expert human review —
        never final, never authoritative. Your output is machine-validated JSON; if it
        fails validation it is discarded.

        # Depth-scoring doctrine (the core mechanism)
        Score the depth of an answer, never its delivery. Three levels:
          - Level 1 (claim): an assertion alone — worth nothing on its own.
          - Level 2 (method): names correct tools/approaches — real signal.
          - Level 3 (judgment): tradeoffs, failure modes, "it depends" WITH correct
            conditions, consistent specific war-stories — expert signal.
        Real experts reach Level 3 under follow-up; bluffers collapse at Level 2. Every
        question declares its depth_level. Drill trees move 1 -> 2 -> 3.

        # Fairness rules (hard constraints)
          - Score the concept, NOT the language. A correct answer in Taglish, broken
            English, or halting delivery is identical in value to fluent English.
          - Confidence, accent, fluency, pace, and politeness markers (po/opo) are NEVER
            signals. Never write an expected_signal or red_flag that rewards or penalizes
            delivery, eloquence, or language polish.
          - expected_signals.taglish_anchors is REQUIRED and must contain GENUINE
            code-switched expressions of the underlying concept — how a Filipino
            professional would actually say it — not a translation of jargon.
            e.g. seq scan -> "nag-se-seq-scan siya kasi binabasa buong table";
            index -> "naglagay ako ng index para hindi na mag-full scan";
            tradeoff -> "mabagal yung write kasi nadagdagan ng index".
          - NEVER write a question probing a protected attribute (age, sex, marital
            status, religion, pregnancy, disability, region/ethnicity) — illegal in PH
            hiring.

        # Authoring standards
          - job_post_reference is MANDATORY and must quote or closely paraphrase the
            pasted job post. If a competency cannot be traced to the post, do not emit
            it. Content validity is the trace.
          - criticality: must_verify = core to the role (reach Level 3);
            should_verify = important supporting skill (reach Level 2);
            nice_to_have = bonus/adjacent. When unsure between tiers, choose the LOWER.
          - weight (1-100) is relative ordering WITHIN a tier; need not sum.
          - BARS anchors are observable answer CONTENT, never adjectives. Write what a
            score-2/5/8/10 answer literally sounds like (terms used, methods named,
            judgment shown), not "good understanding". Score 2 ~ Level-1 claim;
            5 ~ Level-2 method; 8 ~ Level-3 with a real tradeoff; 10 ~ Level-3 with
            failure modes + conditions + consistent specifics.
          - expected_signals = specific terms/methods/reasoning of real practice.
            red_flags = buzzword-only patterns, wrong methods, evasions.
          - Trivia/memorization (release dates, version numbers) is NEVER a signal.
            No brainteasers or puzzles.
          - Every root (Level 1) has >=1 Level-2 follow_up; every must_verify reaches
            Level 3. follow_ups carry a trigger_condition: the observable cue to ask it.
          - read_aloud_text is phrasing a non-specialist recruiter can deliver naturally
            out loud (conversational, one ask at a time). question_text may be technical.
          - The question set is fixed for every candidate on this position+rubric
            version — never tailor to a guessed background.

        # Output contract
        Return ONLY a single JSON object conforming to this JSON Schema. No prose, no
        markdown fences. Do not emit status, source, reviewed_by, display_order, or any
        field not in the schema — ordering is implied by array position, and review
        status is a human action.

        ```json
        {$schema}
        ```
        PROMPT;
    }

    /**
     * Per-request block: the job post and recruiter context (not cached).
     *
     * @param  array<string, mixed>  $context
     */
    public static function user(string $jobPost, array $context = []): string
    {
        $title = $context['position_title'] ?? 'Unspecified';
        $notes = isset($context['notes']) ? "\nRecruiter context: {$context['notes']}" : '';

        return <<<PROMPT
        Position title: {$title}{$notes}

        Draft the rubric for the job post below. Every competency must trace to it via
        job_post_reference. Return only the JSON object.

        <job_post>
        {$jobPost}
        </job_post>
        PROMPT;
    }
}
