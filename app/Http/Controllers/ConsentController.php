<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Enums\InterviewStatus;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\Interview;
use App\Support\Consent\ConsentText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Public, unauthenticated candidate consent flow (no login — the candidate is not
 * a user). Reached via the unguessable consent_token. Consent must be captured
 * BEFORE any recording (Product Principle 6).
 */
class ConsentController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $interview = $this->resolve($token);
        $locale = $request->query('lang') === 'tl' ? 'tl' : 'en';
        $org = $interview->organization;

        return Inertia::render('consent/show', [
            'token' => $token,
            'locale' => $locale,
            'organizationName' => $org->name,
            'candidateName' => $interview->candidate_name,
            'alreadyConsented' => $interview->hasConsent(),
            'copy' => ConsentText::for($locale, $org->name, $this->retentionPhrase($org->effectiveRetentionDays())),
            'consentTextVersion' => ConsentText::VERSION,
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $interview = $this->resolve($token);

        // Idempotent: if consent already exists, just show the confirmation state.
        if ($interview->hasConsent()) {
            return redirect()->route('consent.show', $token);
        }

        $validated = $request->validate([
            'affirm' => ['accepted'], // the checkbox must be ticked
            'locale' => ['required', 'in:en,tl'],
        ]);

        DB::transaction(function () use ($interview, $validated, $request): void {
            ConsentRecord::create([
                'organization_id' => $interview->organization_id,
                'interview_id' => $interview->id,
                'type' => ConsentType::Granted,
                'method' => ConsentMethod::CandidateLink,
                'candidate_name' => $interview->candidate_name,
                'candidate_email' => $interview->candidate_email,
                'consent_text_version' => ConsentText::VERSION,
                'locale' => $validated['locale'],
                'ip_address' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
            ]);

            if ($interview->status === InterviewStatus::Draft) {
                $interview->transitionTo(InterviewStatus::Consented);
            }

            AuditLog::create([
                'organization_id' => $interview->organization_id,
                'action' => AuditAction::ConsentCreated,
                'subject_type' => Interview::class,
                'subject_id' => $interview->id,
                'ip_address' => $request->ip(),
                'context' => ['method' => ConsentMethod::CandidateLink->value, 'consent_text_version' => ConsentText::VERSION],
            ]);
        });

        return redirect()->route('consent.show', $token)
            ->with('success', 'Thank you — your consent has been recorded.');
    }

    private function resolve(string $token): Interview
    {
        $interview = Interview::where('consent_token', $token)->first();

        abort_if($interview === null, HttpResponse::HTTP_NOT_FOUND);
        abort_if(
            $interview->consent_token_expires_at !== null && $interview->consent_token_expires_at->isPast(),
            HttpResponse::HTTP_GONE,
            'This consent link has expired.',
        );

        return $interview;
    }

    private function retentionPhrase(int $days): string
    {
        if ($days % 365 === 0) {
            $years = intdiv($days, 365);

            return $years === 1 ? '1 year' : "{$years} years";
        }

        return "{$days} days";
    }
}
