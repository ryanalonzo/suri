<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InterviewMode;
use App\Enums\InterviewStatus;
use App\Http\Requests\StoreInterviewRequest;
use App\Models\Interview;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InterviewController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Interview::class);

        $interviews = Interview::query()
            ->where('organization_id', request()->user()->organization_id)
            ->with('position:id,title')
            ->latest()
            ->get(['id', 'position_id', 'candidate_name', 'status', 'scheduled_at', 'created_at']);

        return Inertia::render('interviews/index', ['interviews' => $interviews]);
    }

    public function create(): Response
    {
        $this->authorize('create', Interview::class);

        $positions = Position::query()
            ->where('organization_id', request()->user()->organization_id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return Inertia::render('interviews/create', ['positions' => $positions]);
    }

    public function store(StoreInterviewRequest $request): RedirectResponse
    {
        $interview = Interview::create([
            ...$request->validated(),
            'organization_id' => $request->user()->organization_id,
            'owner_user_id' => $request->user()->id,
            'mode' => InterviewMode::Uploaded,
            'status' => InterviewStatus::Draft,
            // Generate the consent link up front so it's shareable immediately.
            'consent_token' => Str::random(48),
            'consent_token_expires_at' => now()->addDays(14),
        ]);

        return redirect()->route('interviews.show', $interview)
            ->with('success', 'Interview created. Share the consent link with the candidate.');
    }

    public function show(Interview $interview): Response
    {
        $this->authorize('view', $interview);

        $interview->load([
            'position:id,title',
            'consentRecord',
            'recordings' => fn ($q) => $q->latest(),
        ]);

        return Inertia::render('interviews/show', [
            'interview' => $interview,
            'consentUrl' => $interview->consent_token
                ? route('consent.show', $interview->consent_token)
                : null,
            'hasConsent' => $interview->hasConsent(),
        ]);
    }
}
