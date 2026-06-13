# Phase 4 — Interviews, Consent & Recording Intake (Notes)

**Status:** ✅ Gate passed (core scope)
**Branch:** `phase/04-interviews`
**Date:** 2026-06-12

## Goal

Create an interview, capture candidate consent (immutable, before any recording), get the
audio in (consent-gated), and enforce real-deletion retention.

## GATE — evidence

> Full happy path: create interview → candidate consents on phone → upload audio → recording
> lands in storage with consent linked. Upload without consent is impossible. Purge job
> tested with time-travel.

| Gate element                          | Evidence                                                                                                                                                                                                                                                     |
| ------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Create interview                      | ✅ `InterviewController` + status machine (`draft → consented → recorded`); consent link generated on creation.                                                                                                                                              |
| Candidate consents on phone           | ✅ Public, no-auth, mobile-first consent page at `/consent/{token}` (Tagalog + English, language toggle); writes the immutable hash-chained `ConsentRecord` and flips to `consented`.                                                                        |
| Upload audio, consent-linked          | ✅ Recording upload stores via the filesystem abstraction (local/fake dev, R2 prod), sha-256 checksum, `consent_record_id` linked, flips to `recorded`.                                                                                                      |
| **Upload without consent impossible** | ✅ Enforced at the app layer (controller) **and** the DB (`recordings.consent_record_id` NOT NULL). Test: upload before consent → blocked, no row.                                                                                                           |
| Purge tested with time-travel         | ✅ `RetentionPurger` + `suri:purge-recordings` (scheduled daily). Test travels 400 days → candidate chain real-deleted, storage object gone, consent survives (interview_id NULL), `candidate_data.purged` logged; a 30-day-old interview is **not** purged. |
| Quality gates                         | ✅ **88 Pest** (258 assertions), 3 Vitest, Pint, ESLint, Prettier, tsc green.                                                                                                                                                                                |

## What shipped

- **Interview lifecycle**: `Interview` status machine (`TRANSITIONS` map + guarded
  `transitionTo()`), CRUD (create/list/show), org-scoped `InterviewPolicy`, minimal
  candidate PII (name + optional email).
- **Candidate consent link**: unguessable `consent_token` (+ expiry) on the interview;
  public `ConsentController` (show/store, no auth); bilingual versioned copy in
  `App\Support\Consent\ConsentText` (v1, EN + TL); submission writes the Phase 2
  immutable/hash-chained `ConsentRecord`, transitions the interview, and audit-logs
  `consent.created`. Affirmation checkbox required; expired link → 410; decline path.
- **Recording intake**: `RecordingController` + `StoreRecordingRequest`
  (mp3/m4a/wav/webm, ≤512 MB), consent-gated, sha-256 checksum, stored on the `suri.storage.disk`
  (local dev / `r2` prod — R2 disk added to `config/filesystems.php`).
- **Retention engine**: `RetentionPurger` real-deletes the candidate-data chain in explicit
  dependency order + removes storage objects (and any consent affirmation audio, note D6);
  keeps `consent_records` (interview_id severed) + `audit_logs`; logs the purge.
  `suri:purge-recordings` command scheduled nightly.
- **UI** (per design direction): interviews list/create/show (consent-link copy button,
  consent-gated upload, recordings list); standalone mobile consent page with TL/EN toggle;
  "Interviews" sidebar nav.

## Decisions & deviations

- **Candidate-link consent only** (Ryan's call) — recruiter-attested verbal consent +
  recorded affirmation deferred. The schema/erasure path already accommodates affirmation
  audio when it lands.
- **Storage on the abstraction, `local` in dev/CI** — the whole flow + tests run with **no
  R2 key**; `Storage::fake` in tests. Signed-URL access + resumable multipart upload deferred.
- **Consent copy authored in-house** — the `talent-compliance-expert` consult stalled, so I
  wrote conservative, RA 10173-aligned bilingual copy (`ConsentText` v1) and flagged it for
  **formal legal review before launch** (Phase 12 external counsel). Versioned so it's
  swappable without breaking old records.

## Notable finding (resolved) — the immutability/purge tension

Two real issues surfaced _because tests run on Postgres_:

1. The Phase 2 `consent_records` immutability trigger forbade **all** updates, which blocked
   the FK `ON DELETE SET NULL` that severs `interview_id` on purge. **Fix:** a dedicated
   `suri_consent_immutable()` trigger that permits _only_ the `interview_id → NULL` sever
   (nothing else changes) and still blocks every other update/delete. The legal record
   (payload + hash) is untouched and still verifies.
2. `evidence → transcript_turn` is `restrictOnDelete`, so a blind cascade couldn't drop
   turns. **Fix:** the purger deletes the chain in explicit deepest-first order (the
   compliance "purge ordering" requirement, Phase 2 note M3 — now done).

## Deferred / follow-ups

- **Formal legal review of the consent copy** (Phase 12 counsel) — highest-priority follow-up.
- Recruiter-attested verbal consent + affirmation audio capture.
- Legal hold / per-interview retention override (Phase 2 note D3); signed-URL media access
    - resumable multipart upload; audio duration probe (Phase 5).
- `/` landing → login/dashboard redirect (cosmetic; deferred earlier).

## Next

Phase 5 — Transcription Pipeline (`TranscriptionProvider` + OpenAI diarization, Pass 2,
transcript viewer). **Do not start until this gate is confirmed.**
