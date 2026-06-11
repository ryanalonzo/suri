# SURI V1 — Implementation Plan (Phases 1–12)

One phase per Claude Code session. Each phase has a GATE — a demonstrable pass/fail
condition. **Do not begin a phase until the previous gate is shown passing.** Record gate
evidence in `docs/phases/PHASE_NN_NOTES.md`.

V1 ships the complete arc: post-interview MVP (Phases 1–7) → pilot-ready product
(Phases 8–9) → live co-pilot (Phases 10–11) → monetized launch (Phase 12).

---

## Phase 1 — Foundations & Scaffold

**Goal:** Production-grade Laravel 12 + Inertia + React 19 + TS skeleton with auth and CI.

- Laravel 12, PostgreSQL 16, Redis, Horizon; Inertia v2 + React 19 + TS strict + Tailwind v4
- Auth: registration disabled by default (invite-only orgs), login, password reset, 2FA-ready
- Base layout shell per frontend-design-expert (sidebar nav, page header pattern, toast system)
- Pest + Vitest wired into CI (GitHub Actions); pint + eslint + typecheck on pre-commit
- `config/suri.php` created with provider/model keys
- Seeders: demo org + demo recruiter

**GATE:** Fresh clone → `composer setup` → migrate/seed → login → green CI on first PR.

---

## Phase 2 — Domain Model & Migrations

**Goal:** The full V1 schema, reviewed by backend-architect + interview-science-expert.

Tables (org-scoped, soft deletes where noted):

- `organizations`, `users` (role: admin/recruiter), `invitations`
- `positions` (title, description, status), `competencies` (per position: name, weight,
  criticality: must_verify/should_verify/nice_to_have)
- `rubrics` (per competency, versioned, status: draft/expert_reviewed/live),
  `rubric_questions` (question text, level 1–3 drill depth, expected_signals jsonb,
  red_flags jsonb, parent_question_id for drill-down tree)
- `interviews` (position, candidate_name\*, scheduled_at, mode: uploaded/live, status),
  `consent_records` (immutable, hash-chained), `recordings` (R2 key, duration, channels)
- `transcript_turns` (interview, speaker: interviewer/candidate, started_ms, ended_ms,
  text, pass: live/final, confidence)
- `evaluations` (interview, prompt_version, model, raw_response jsonb, status),
  `skill_scores` (evaluation, competency, score 0–10 nullable, status:
  verified/weak/untested), `evidence` (skill_score, transcript_turn, quote, note)
- `scorecards` (evaluation, overall_score, recommendation enum, narrative),
  `process_audits` (coverage stats, talk_time jsonb, flags jsonb)
- `audit_logs` (who read/exported what, when)

\*Candidate PII minimal by design: name + optional email only.

**GATE:** `migrate:fresh --seed` green; model factories for every table; relationship tests
pass; ERD exported to `docs/erd.md` (dbml).

---

## Phase 3 — Role & Rubric Engine

**Goal:** Define a position → AI drafts the rubric → expert review → live. (The moat.)

- Position + competency CRUD (recruiter UI)
- `RubricDraftPrompt`: paste job post → Claude drafts competencies + question banks +
  drill-down trees + expected signals/red flags per question (schema-validated JSON)
- Review workflow: draft → expert_reviewed (with reviewer attribution) → live; versioning
  (editing a live rubric creates v+1; interviews pin the rubric version used)
- Seed library: the 5 launch rubrics (AWS, Laravel, PostgreSQL, ReactJS, VueJS) authored
  properly — Ryan reviews these personally; plus 3 non-tech demos (Accountant, HR Officer,
  Systems Analyst) drafted via interview-science-expert + talent-compliance-expert
- Golden tests: RubricDraftPrompt output validates against schema for 5 sample job posts

**GATE:** From a pasted job post to a live, versioned rubric entirely in the UI; the 5
launch rubrics seeded and marked expert_reviewed.

---

## Phase 4 — Interviews, Consent & Recording Intake

**Goal:** Create an interview, capture consent, get audio in.

- Interview CRUD (position, candidate, schedule); status machine
  (draft → consented → recorded → transcribing → evaluating → complete → archived)
- Consent capture: shareable candidate consent link (mobile-friendly page, Tagalog +
  English copy from talent-compliance-expert) OR recruiter-attested verbal consent with
  recorded affirmation; immutable ConsentRecord either way
- Upload recording (mp3/m4a/wav/webm, up to 2h) → R2 via signed multipart; checksum;
  audio duration probe; reject if no consent record
- Retention engine: per-org retention days, nightly purge job (audio + transcripts +
  derived data), deletion log

**GATE:** Full happy path: create interview → candidate consents on phone → upload audio →
recording lands in R2 with consent linked. Upload without consent is impossible. Purge job
tested with time-travel.

---

## Phase 5 — Transcription Pipeline

**Goal:** Recording → diarized, Taglish-faithful transcript via the provider interface.

- `TranscriptionProvider` contract + `OpenAiTranscriptionProvider`
  (gpt-4o-transcribe-diarize); chunking for >25MB files with overlap-stitching;
  speaker mapping (diarized speakers → interviewer/candidate via recruiter confirmation
  UI showing first utterances)
- Queued `TranscribeRecording` job: retries, idempotency, failure surfaced in UI
- Transcript viewer page: turn-by-turn, speaker-colored, timestamps, audio scrubber
  synced to turns (signed URL streaming)
- Fixtures: 3 real Taglish mock-interview recordings committed (Ryan provides);
  snapshot tests assert technical terms survive (EXPLAIN ANALYZE, accruals, twin-notice)

**GATE:** Upload one of the fixture recordings → complete diarized transcript viewable with
synced audio, Taglish intact, technical terms correct. Provider swap is a config change
(proven with a `FakeTranscriptionProvider` test).

---

## Phase 6 — Evaluation Engine (the product's brain)

**Goal:** Transcript + rubric → per-skill depth scores with evidence. Built WITH
interview-science-expert; reviewed by talent-compliance-expert.

- `BluffDetectionPrompt` + `ScorecardPrompt` (Sonnet 4.6, prompt-cached rubric):
  input = diarized transcript + pinned rubric version; output = schema-validated JSON:
  per-competency {score|null, status verified/weak/untested, evidence[{turn_id, quote,
  why_it_matters}], depth_level_reached}
- Scoring anchors enforced in-prompt: specificity, correct tooling/method, tradeoff
  awareness; explicit instruction set forbidding language/accent/fluency penalties
- `EvaluationProvider` contract + `AnthropicEvaluationProvider`; queued job; stores
  prompt_version + raw response for audit
- Golden fixture suite: known-strong, known-bluff, and strong-but-Taglish answer sets per
  launch skill; tests assert the bluffer scores low, the Taglish expert scores high
- Overall score = criticality-weighted aggregate; untested skills excluded and reported

**GATE:** The golden suite passes: bluffed PostgreSQL answers score ≤4 with cited evidence;
the same content expressed in heavy Taglish scores within 1 point of its English
equivalent. This gate is the product. Do not proceed on a partial pass.

---

## Phase 7 — Scorecard & Process Audit UI

**Goal:** The deliverable recruiters pay for. Design: frontend-design-expert decides;
seed direction from partner pitch (docs/DESIGN_DIRECTION.md).

- Scorecard page: overall score, recommendation, per-skill bars with
  verified/weak/untested chips, radar, talk-time donut, evidence blocks deep-linking to
  transcript turns (click quote → transcript scrolls + audio cues)
- `ProcessAuditPrompt`: coverage (X of Y must-verify competencies), talk-time ratio,
  drill-down depth avg, leading-question flags with rewrite suggestions, non-job-relevant
  question flags (timestamped) — interviewer coaching, framed constructively
- PDF export (org-branded), shareable read-only link (expiring, audit-logged)
- Email notification when scorecard ready

**GATE:** Upload fixture recording → complete scorecard with working evidence deep-links and
clean PDF export, end to end, no manual steps.

---

## Phase 8 — Multi-tenancy Hardening & Team Workflows

**Goal:** Safe for multiple real organizations.

- Org-scoped authorization audit (policies on every model; Pest tests prove cross-org
  isolation); roles: admin (billing, members, retention) vs recruiter
- Member invitations, position assignment, interview ownership + handoff
- Dashboard: pipeline view (interviews by status), recent scorecards, coverage stats
- Audit log viewer (admin): who accessed which candidate data, exports, deletions
- Rate limiting, signed URL TTL review, security pass with cybersecurity-expert checklist

**GATE:** Two seeded orgs; automated tests prove zero cross-tenant access on every
endpoint; security checklist signed off in phase notes.

---

## Phase 9 — Pilot Polish & Feedback Loop

**Goal:** 2–3 friendly agencies/recruiters running real screenings.

- Onboarding flow: create org → first position → rubric draft → first interview in <15 min
  (guided, empty states per frontend-design-expert)
- Recruiter feedback widget on scorecards (was this accurate? hire outcome follow-up)
- Evaluation disagreement flag: recruiter disputes a skill score → logged with reason →
  feeds prompt iteration backlog
- Ops: Horizon dashboards, Sentry, uptime checks, backup/restore drill documented
- Cost telemetry: per-interview AI spend recorded (tokens + audio minutes) → admin report

**GATE:** A real external recruiter completes a real screening unassisted and receives a
scorecard they act on. Cost-per-interview telemetry confirms ≤ ₱20 average.

---

## Phase 10 — Live Capture Foundations

**Goal:** Two-channel live audio in the browser, recorded reliably. No AI yet.

- Live interview mode: mic capture (recruiter) + tab-audio capture via getDisplayMedia
  (remote candidate) OR single-mic room mode; channel-mapped recording uploaded in chunks
  (resumable; survives refresh)
- Reverb wired: interview session channel, presence, recording state events
- Device check screen (mic levels, tab-audio test) before session start
- In-person fallback: single channel + Pass-2 diarization (existing pipeline)
- Chrome/Edge desktop only; graceful unsupported-browser messaging

**GATE:** A full 15-minute mock interview (one remote via Meet, one in-person) recorded
through the browser with zero audio loss, chunks reassembled, Pass-2 transcript correct.

---

## Phase 11 — Live Co-Pilot

**Goal:** The signature product moment: real-time probes and coverage during the interview.

- Streaming STT bench FIRST (½ day): OpenAI Realtime vs Speechmatics RT vs Deepgram on the
  fixture clips; pick by probe-trigger accuracy + latency; implement behind
  `StreamingTranscriptionProvider`
- Live loop: finalized turns → queued Haiku 4.5 calls (cached rubric) → Reverb events:
  suggested probe cards (read-aloud ready), per-competency coverage meters, neutral notes.
  NO candidate scores live (Product Principle 4)
- Recruiter co-pilot screen: current probe, drill-down tree position, coverage sidebar,
  elapsed/remaining time vs uncovered must-verify skills ("triage nudges")
- Probe latency budget: ≤3s from candidate finishing an answer to probe card rendered
- Session end → Pass 2 transcription → existing evaluation pipeline (two-pass complete)

**GATE:** Live mock interview where the recruiter (a non-engineer) successfully drills a
planted bluffer using only on-screen probes; p90 probe latency ≤3s; final scorecard matches
the Phase 6 golden expectations.

---

## Phase 12 — Billing, Tiers & Launch

**Goal:** Money in, sustainably.

- Plans: Starter ₱2,999 / Team ₱8,999 / Agency ₱24,999 (interview quotas per pitch);
  metering on completed evaluations; overage handling; PH-friendly payments (cards +
  GCash/Maya via Xendit or PayMongo — research spike, pick one)
- Plan gating (live mode = Team+; white-label export = Agency); usage dashboard
- Marketing site: adapt partner pitch page into public landing (frontend-design-expert)
- Legal pack with talent-compliance-expert: ToS, Privacy Policy (DPA-compliant), candidate
  consent text finalized, AI-assisted-hiring disclosure template for customers
- Launch runbook: support inbox, status page, incident playbook, pricing FAQ

**GATE:** First paying organization completes a billed interview cycle end-to-end;
legal pack reviewed by an actual lawyer (external — budget for it).

---

## Post-V1 backlog (do not build in V1)

ATS integrations/API, white-label scorecards, role-pack marketplace, talent analytics,
SSO/SAML, on-prem/residency options, multi-language UI, mobile companion app.
