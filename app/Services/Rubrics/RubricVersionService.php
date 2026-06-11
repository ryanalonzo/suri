<?php

declare(strict_types=1);

namespace App\Services\Rubrics;

use App\Enums\RubricStatus;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The rubric lifecycle (the moat). draft -> expert_reviewed -> live, with
 * reviewer attribution. Editing a live rubric never mutates it — it forks a new
 * draft version. At most one live version per competency (also enforced by a DB
 * partial unique index); publishing archives the prior live version.
 */
class RubricVersionService
{
    /**
     * draft -> expert_reviewed, recording who reviewed it.
     */
    public function markExpertReviewed(Rubric $rubric, User $reviewer): Rubric
    {
        if ($rubric->status !== RubricStatus::Draft) {
            throw new RuntimeException('Only a draft rubric can be marked expert_reviewed.');
        }

        $rubric->forceFill([
            'status' => RubricStatus::ExpertReviewed,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ])->save();

        return $rubric;
    }

    /**
     * expert_reviewed -> live. Archives any currently-live version of the same
     * competency first (one live per competency).
     */
    public function publish(Rubric $rubric): Rubric
    {
        if ($rubric->status !== RubricStatus::ExpertReviewed) {
            throw new RuntimeException('Only an expert_reviewed rubric can be published live.');
        }

        return DB::transaction(function () use ($rubric): Rubric {
            Rubric::where('competency_id', $rubric->competency_id)
                ->where('status', RubricStatus::Live->value)
                ->where('id', '!=', $rubric->id)
                ->update(['status' => RubricStatus::Archived->value]);

            $rubric->forceFill(['status' => RubricStatus::Live])->save();

            return $rubric;
        });
    }

    /**
     * Fork a live (or any) rubric into a new editable draft at version+1, deep-
     * copying the question tree. Interviews keep pointing at the pinned version.
     */
    public function forkForEdit(Rubric $source): Rubric
    {
        return DB::transaction(function () use ($source): Rubric {
            $nextVersion = (int) Rubric::where('competency_id', $source->competency_id)->max('version') + 1;

            $draft = Rubric::create([
                'organization_id' => $source->organization_id,
                'competency_id' => $source->competency_id,
                'parent_rubric_id' => $source->id,
                'version' => $nextVersion,
                'status' => RubricStatus::Draft,
                'source' => $source->source,
                'scoring_guide' => $source->scoring_guide,
                'model_answers' => $source->model_answers,
            ]);

            $roots = $source->questions()->whereNull('parent_question_id')->orderBy('display_order')->get();
            foreach ($roots as $order => $root) {
                $this->copyQuestion($root, $draft, null, $order);
            }

            return $draft;
        });
    }

    private function copyQuestion(RubricQuestion $source, Rubric $target, ?int $parentId, int $order): void
    {
        $copy = RubricQuestion::create([
            'organization_id' => $target->organization_id,
            'rubric_id' => $target->id,
            'parent_question_id' => $parentId,
            'depth_level' => $source->depth_level,
            'question_text' => $source->question_text,
            'read_aloud_text' => $source->read_aloud_text,
            'intent' => $source->intent,
            'expected_signals' => $source->expected_signals,
            'red_flags' => $source->red_flags,
            'model_answer' => $source->model_answer,
            'trigger_condition' => $source->trigger_condition,
            'display_order' => $order,
        ]);

        $children = $source->children()->orderBy('display_order')->get();
        foreach ($children as $childOrder => $child) {
            $this->copyQuestion($child, $target, $copy->id, $childOrder);
        }
    }
}
