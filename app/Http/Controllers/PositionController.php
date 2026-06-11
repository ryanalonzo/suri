<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePositionRequest;
use App\Http\Requests\UpdatePositionRequest;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PositionController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Position::class);

        $positions = Position::query()
            ->where('organization_id', request()->user()->organization_id)
            ->withCount('competencies')
            ->latest()
            ->get(['id', 'title', 'status', 'created_at']);

        return Inertia::render('positions/index', [
            'positions' => $positions,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Position::class);

        return Inertia::render('positions/create');
    }

    public function store(StorePositionRequest $request): RedirectResponse
    {
        $position = Position::create([
            ...$request->validated(),
            'organization_id' => $request->user()->organization_id,
            'created_by_user_id' => $request->user()->id,
        ]);

        return redirect()->route('positions.show', $position)
            ->with('success', 'Position created.');
    }

    public function show(Position $position): Response
    {
        $this->authorize('view', $position);

        $position->load([
            'competencies' => fn ($q) => $q->orderBy('display_order')->orderBy('name'),
            'competencies.rubrics' => fn ($q) => $q->orderByDesc('version'),
        ]);

        return Inertia::render('positions/show', [
            'position' => $position,
        ]);
    }

    public function edit(Position $position): Response
    {
        $this->authorize('update', $position);

        return Inertia::render('positions/edit', [
            'position' => $position->only('id', 'title', 'description', 'job_post', 'status'),
        ]);
    }

    public function update(UpdatePositionRequest $request, Position $position): RedirectResponse
    {
        $this->authorize('update', $position);

        $position->update($request->validated());

        return redirect()->route('positions.show', $position)
            ->with('success', 'Position updated.');
    }

    public function destroy(Position $position): RedirectResponse
    {
        $this->authorize('delete', $position);

        $position->delete();

        return redirect()->route('positions.index')
            ->with('success', 'Position archived.');
    }
}
