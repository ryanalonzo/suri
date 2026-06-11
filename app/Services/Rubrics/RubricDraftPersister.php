<?php

declare(strict_types=1);

namespace App\Services\Rubrics;

use App\Enums\RubricSource;
use App\Enums\RubricStatus;
use App\Models\Competency;
use App\Models\Position;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use Illuminate\Support\Facades\DB;

/**
 * Persists a validated rubric draft onto a position. The model owns content; the
 * DATABASE owns identity — we walk the nested follow_ups tree depth-first,
 * assigning parent_question_id from the just-inserted parent and display_order
 * from sibling index. Every rubric is written as source=ai_drafted, status=draft
 * (v1); promotion to expert_reviewed/live is a separate human action.
 *
 * @phpstan-type DraftArray array<string, mixed>
 */
class RubricDraftPersister
{
    /**
     * @param  array<string, mixed>  $draft  schema- and semantics-validated draft
     * @return list<int> created competency IDs
     */
    public function persist(Position $position, array $draft, RubricSource $source = RubricSource::AiDrafted): array
    {
        return DB::transaction(function () use ($position, $draft, $source): array {
            $competencyIds = [];

            foreach ($draft['competencies'] as $index => $c) {
                $competency = Competency::create([
                    'organization_id' => $position->organization_id,
                    'position_id' => $position->id,
                    'name' => $c['name'],
                    'slug' => $c['slug'],
                    'description' => $c['description'],
                    'criticality' => $c['criticality'],
                    'weight' => $c['weight'],
                    'job_post_reference' => $c['job_post_reference'],
                    'display_order' => $index,
                ]);

                $rubric = Rubric::create([
                    'organization_id' => $position->organization_id,
                    'competency_id' => $competency->id,
                    'version' => 1,
                    'status' => RubricStatus::Draft,
                    'source' => $source,
                    'scoring_guide' => $c['rubric']['scoring_guide'],
                    'model_answers' => $c['rubric']['model_answers'],
                ]);

                foreach ($c['questions'] as $order => $root) {
                    $this->persistQuestion($rubric, $root, null, $order);
                }

                $competencyIds[] = $competency->id;
            }

            return $competencyIds;
        });
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function persistQuestion(Rubric $rubric, array $node, ?int $parentId, int $order): void
    {
        $question = RubricQuestion::create([
            'organization_id' => $rubric->organization_id,
            'rubric_id' => $rubric->id,
            'parent_question_id' => $parentId,
            'depth_level' => $node['depth_level'],
            'question_text' => $node['question_text'],
            'read_aloud_text' => $node['read_aloud_text'] ?? null,
            'intent' => $node['intent'] ?? null,
            'expected_signals' => $node['expected_signals'] ?? null,
            'red_flags' => $node['red_flags'] ?? null,
            'model_answer' => $node['model_answer'] ?? null,
            'trigger_condition' => $node['trigger_condition'] ?? null,
            'display_order' => $order,
        ]);

        foreach ($node['follow_ups'] ?? [] as $childOrder => $child) {
            $this->persistQuestion($rubric, $child, $question->id, $childOrder);
        }
    }
}
