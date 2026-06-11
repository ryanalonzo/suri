<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\DraftRubricRequest;
use App\Jobs\DraftRubricJob;
use App\Models\AuditLog;
use App\Models\Position;
use App\Models\Rubric;
use App\Models\RubricQuestion;
use App\Services\Rubrics\RubricVersionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class RubricController extends Controller
{
    public function __construct(private readonly RubricVersionService $versions) {}

    /**
     * Queue an AI rubric draft for a position from a pasted job post.
     */
    public function draft(DraftRubricRequest $request, Position $position): RedirectResponse
    {
        $this->authorize('update', $position);

        // Keep the job post on the position so it's traceable + re-draftable.
        $position->update(['job_post' => $request->string('job_post')->value()]);

        DraftRubricJob::dispatch($position->id, $request->string('job_post')->value());

        return redirect()->route('positions.show', $position)
            ->with('info', 'Drafting the rubric — this runs in the background and will appear shortly.');
    }

    /**
     * The review screen: a rubric version with its full drill-down question tree.
     */
    public function show(Rubric $rubric): Response
    {
        $this->authorize('view', $rubric);

        $rubric->load([
            'competency.position',
            'questions' => fn ($q) => $q->orderBy('display_order'),
            'reviewer:id,name',
        ]);

        return Inertia::render('rubrics/review', [
            'rubric' => $rubric,
            'competency' => $rubric->competency,
            'position' => $rubric->competency->position->only('id', 'title'),
            'questionTree' => $this->buildTree($rubric->questions),
        ]);
    }

    public function review(Rubric $rubric): RedirectResponse
    {
        $this->authorize('review', $rubric);

        $this->versions->markExpertReviewed($rubric, request()->user());

        return back()->with('success', 'Rubric marked expert-reviewed.');
    }

    public function publish(Rubric $rubric): RedirectResponse
    {
        $this->authorize('publish', $rubric);

        $this->versions->publish($rubric);

        AuditLog::create([
            'organization_id' => $rubric->organization_id,
            'user_id' => request()->user()->id,
            'action' => AuditAction::RubricPublished,
            'subject_type' => Rubric::class,
            'subject_id' => $rubric->id,
            'context' => ['competency_id' => $rubric->competency_id, 'version' => $rubric->version],
        ]);

        return back()->with('success', 'Rubric is now live.');
    }

    public function fork(Rubric $rubric): RedirectResponse
    {
        $this->authorize('update', $rubric);

        $draft = $this->versions->forkForEdit($rubric);

        return redirect()->route('rubrics.show', $draft)
            ->with('success', "Created editable draft v{$draft->version}.");
    }

    /**
     * Nest a flat, ordered question collection into the drill-down tree.
     *
     * @param  Collection<int, RubricQuestion>  $questions
     * @return list<array<string, mixed>>
     */
    private function buildTree($questions): array
    {
        $byParent = $questions->groupBy('parent_question_id');

        $build = function (?int $parentId) use (&$build, $byParent): array {
            return $byParent->get($parentId, collect())->map(fn ($q) => [
                ...$q->toArray(),
                'children' => $build($q->id),
            ])->values()->all();
        };

        return $build(null);
    }
}
