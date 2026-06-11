# SURI — Interview Intelligence Platform

> _Suri_ (Filipino): to examine, to scrutinize.

AI co-pilot for recruiters. Listens to interviews (HR interviewer + candidate), feeds the
recruiter expert-level probing questions for **any role**, and scores every answer for
**depth, not delivery** — producing evidence-linked scorecards that catch confident bluffers
and protect genuinely skilled candidates who interview in Taglish.

**This is a funded, long-term production product** (Singaporean backing, Philippine market).
Build accordingly: no shortcuts on security, data privacy, or test coverage.

---

## Product Principles (non-negotiable)

1. **Score substance, not English.** "Kasi nag-se-seq-scan siya sa malaking table" is a
   CORRECT answer. Technical substance is extracted across code-switching. Language polish,
   accent, and fluency are NEVER scoring inputs. This is enforced in every evaluation prompt
   and verified by tests with Taglish fixtures.
2. **Evidence or it didn't happen.** Every score links to exact quotes + timestamps from the
   transcript. No score without evidence. The scorecard must survive a hiring dispute.
3. **Honest coverage.** Skills are marked Verified / Weak / Untested. Never imply coverage
   that didn't happen. 15 minutes cannot deeply verify 5 skills — say so.
4. **Live output is neutral; judgment is post-interview.** During the interview the recruiter
   sees notes, probes, and coverage flags — never candidate scores. Final scoring happens
   after the session ends. This is a bias-mitigation requirement, not a UX choice.
5. **AI assists; humans decide.** SURI produces recommendations and evidence. The hiring
   decision belongs to the employer. UI copy must always reflect this.
6. **Consent first.** No recording, transcription, or evaluation without captured candidate
   consent. DPA (RA 10173) compliance is designed in, not bolted on.

## Stack

- **Backend:** Laravel 12 (PHP 8.3+), PostgreSQL 16, Redis (queues/cache), Laravel Reverb
  (WebSockets, Phase 10+), Laravel Horizon (queue monitoring)
- **Frontend:** React 19 + TypeScript (strict), Inertia.js v2, Tailwind CSS v4
- **AI:** OpenAI `gpt-4o-transcribe-diarize` (transcription), Anthropic Claude
  (Haiku 4.5 for live loop, Sonnet 4.6 for scorecards) — both behind provider interfaces
- **Storage:** Cloudflare R2 (audio recordings, S3-compatible), signed URLs only
- **Testing:** Pest (backend), Vitest + Testing Library (frontend)

## Architecture Rules

### Provider abstraction (mandatory)

No vendor SDK call outside its provider class. Core interfaces in `app/Contracts/`:

```php
interface TranscriptionProvider {
    public function transcribe(Recording $recording, TranscriptionOptions $opts): TranscriptResult;
    public function supportsStreaming(): bool;
}
interface EvaluationProvider {
    public function evaluate(EvaluationRequest $request): EvaluationResult;
}
```

Implementations: `OpenAiTranscriptionProvider` (primary), with Speechmatics/Deepgram slots
reserved. Switching vendors must be a config change (`config/suri.php`), never a refactor.

### Two-pass transcription

- **Pass 1 (live, Phase 10+):** streaming STT for real-time probes. Good-enough accuracy,
  speed matters.
- **Pass 2 (always):** full recording through `gpt-4o-transcribe-diarize` post-interview.
  This is the evidence-grade transcript that scorecards cite. Phase 1–9 only has Pass 2.

### Prompts are first-class artifacts

All Claude prompts live in `app/Prompts/` as versioned classes (e.g.
`BluffDetectionPrompt`, `ScorecardPrompt`, `RubricDraftPrompt`, `ProcessAuditPrompt`).
Each has: a version constant, golden-fixture tests in `tests/Prompts/`, and a changelog
comment. Prompt changes are code changes — reviewed, tested, versioned. Use prompt caching
for rubric content (structural to unit economics).

### Queue everything AI

No synchronous AI calls in HTTP requests. Transcription and evaluation are queued jobs with
retry/backoff, idempotency keys, and failure states visible in the UI.

## Domain Model (core nouns — see docs/SURI_V1_PLAN.md Phase 2 for full schema)

`Organization` → `User` (recruiter/admin) → `Position` (role being hired) →
`Competency` (skill to verify) → `Rubric` (per competency: question bank, drill-down tree,
model answers, scoring anchors) → `Interview` → `Recording` → `TranscriptTurn`
(speaker-attributed) → `Evaluation` → `SkillScore` → `Evidence` (quote + timestamp + turn ref)
→ `Scorecard` → `ProcessAudit` (interviewer feedback) → `ConsentRecord`

## Compliance & Security Rules

- Candidate audio/transcripts are **sensitive personal data**: encrypt at rest, signed URLs
  with short TTL, org-scoped access, full audit log on every read.
- Retention policy enforced by scheduled job (default: configurable per org, hard cap).
  Deletion is real deletion (audio + transcript + derived rows), logged.
- Consent captured BEFORE recording starts; consent record immutable.
- Scoring inputs are auditable: every Evaluation stores prompt version + model + raw response.
- Never log transcript content or candidate PII to application logs.
- Anti-discrimination guard: the ProcessAudit flags non-job-relevant questions (age, marital
  status, religion, pregnancy, etc. — see `talent-compliance-expert` agent). Evaluation
  prompts must never use protected attributes.

## Workflow

- **One phase per session.** Read `docs/SURI_V1_PLAN.md`, work the current phase only.
  Do not start a phase until the previous phase's GATE is demonstrably passed.
- **Plan → migrate → implement → test → demo.** Every phase ends with passing tests and a
  short `docs/phases/PHASE_NN_NOTES.md` (what shipped, decisions made, gate evidence).
- **Definition of done:** migrations reversible; Pest + Vitest green; no `any` types;
  N+1 queries checked; empty/loading/error states implemented; DPA rules respected.

## Agents & Skills

Specialized agents in `.claude/agents/` — delegate, don't improvise:

- **hr-recruitment-expert** — recruiter workflows, screening process, what recruiters
  actually need on screen. Consult for any recruiter-facing feature or flow.
- **interview-science-expert** — structured interviewing, rubric design, BARS scoring,
  bias mitigation. THE authority on rubric schema, scoring logic, and evaluation prompts.
- **talent-compliance-expert** — PH labor law in hiring, DPA/consent, illegal interview
  questions, AI-in-hiring fairness. Consult before shipping anything that scores people.

Global skills also apply (backend-architect, cybersecurity-expert, qa-expert,
compliance-officer, researcher).

**Design authority: `frontend-design-expert` skill decides all UI/UX.** Apply it for every
component, page, and flow. Direction may be updated on the fly by Ryan — current direction
lives in `docs/DESIGN_DIRECTION.md` (create on first UI phase; seed from the partner pitch
aesthetic: cool slate paper, ink blue, verified-green/flag-red semantics, Bricolage
Grotesque + Instrument Sans + JetBrains Mono. Treat as starting point, not law).

## Environment

```
OPENAI_API_KEY=            # transcription
ANTHROPIC_API_KEY=         # evaluation
SURI_TRANSCRIPTION_PROVIDER=openai
SURI_EVAL_MODEL_LIVE=claude-haiku-4-5-20251001
SURI_EVAL_MODEL_SCORECARD=claude-sonnet-4-6
R2_* / AWS_*               # recording storage
REVERB_*                   # Phase 10+
```

## Current status

**Phase 1 (Foundations & Scaffold) complete** — see `docs/phases/PHASE_01_NOTES.md`.
Laravel 12 + Inertia v2 + React 19 (TS strict) + Tailwind v4 scaffold is in place on
PostgreSQL + Redis (predis) + Horizon, with invite-only auth, the app shell, `config/suri.php`,
demo seeders, and green Pest/Vitest/Pint/ESLint/typecheck gates. **Next: Phase 2 — Domain
Model & Migrations.** Always work the single current phase (see plan + latest
`docs/phases/PHASE_NN_NOTES.md`); do not start a phase until the prior phase's GATE evidence
is recorded.

Package manager is **npm** (not pnpm). Local: PHP 8.5, PostgreSQL 18, Redis; CI runs PHP 8.4
/ Node 22. Test suite runs on in-memory SQLite (`phpunit.xml`) — move to pgsql when Phase 2
adds `jsonb`.

## Commands

```bash
composer setup            # one-shot bootstrap: install, key, migrate:fresh --seed, build
composer test             # config:clear + artisan test (Pest)
php artisan migrate:fresh --seed   # rebuild DB with demo org + admin + recruiter
php artisan horizon       # queue worker/monitor — required; all AI runs as queued jobs
composer dev              # serve + queue + logs + vite concurrently

# Backend (Pest)
./vendor/bin/pest                         # full suite
./vendor/bin/pest --filter=OrganizationTest
./vendor/bin/pest path/to/SomeTest.php    # single file
./vendor/bin/pest tests/Prompts           # prompt golden-fixture tests (Phase 3+)

# Frontend (Vitest)
npm run test                              # full suite (vitest run)
npm run test:watch                        # watch mode
npm run test -- resources/js/path.test.ts # single file
npm run dev                               # Vite dev server

# Quality gates (pre-commit via husky/lint-staged; CI must be green to pass any phase)
./vendor/bin/pint         # PHP formatter (--test to check only)
npm run lint:check        # ESLint (npm run lint to auto-fix)
npm run typecheck         # tsc --noEmit (strict; no `any`)
npm run format:check      # Prettier (npm run format to write)
```

Demo logins (local): `admin@suri.test` / `recruiter@suri.test`, password `password`.

Definition of done for every phase: migrations reversible, Pest + Vitest green, no `any`,
N+1 checked, empty/loading/error states present, DPA rules respected.

## What NOT to do

- No vendor SDK calls outside providers. No synchronous AI in requests.
- No scoring of language quality, accent, or fluency — anywhere, ever.
- No live candidate scores shown mid-interview.
- No transcript/PII in logs. No unsigned media URLs.
- No generic AI aesthetics (see frontend-design-expert anti-patterns).
- No phase-skipping. No untested prompts.
