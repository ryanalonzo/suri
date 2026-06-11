# Phase 2 — Domain Model & Migrations (Notes)

**Status:** ✅ Gate passed
**Branch:** `phase/01-foundations` (Phase 2 work; branch to be renamed/merged per workflow)
**Date:** 2026-06-11

## Goal

The full V1 schema — ~17 tables from `Organization` down to `audit_logs` — as reversible
migrations with a PHP-enum + CHECK-constraint strategy, correct tenancy/soft-delete/
immutability semantics, a model + factory for every table, relationship/invariant tests,
and a DBML ERD. Schema only: no UI, no AI.

## GATE — evidence

> `migrate:fresh --seed` green; model factories for every table; relationship tests pass;
> ERD exported to `docs/erd.md` (dbml).

| Gate element                   | Evidence                                                                                                                                                                                                                         |
| ------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `migrate:fresh --seed` green   | ✅ on PostgreSQL; forward + full rollback both clean (trigger/function ordering verified)                                                                                                                                        |
| 17 domain tables               | ✅ organizations, users, invitations, positions, competencies, rubrics, rubric_questions, interviews, consent_records, recordings, transcript_turns, evaluations, skill_scores, evidence, scorecards, process_audits, audit_logs |
| Factory for every table        | ✅ 16 factories; "every domain table has a working factory" test passes                                                                                                                                                          |
| Relationship + invariant tests | ✅ **54 Pest tests, 150 assertions** (22 new Schema tests); Pint clean                                                                                                                                                           |
| ERD                            | ✅ `docs/erd.md` (DBML, renders on dbdiagram.io)                                                                                                                                                                                 |
| Expert review                  | ✅ schema designed with **interview-science-expert** + **backend-architect**; consent/retention/DPA reviewed by **talent-compliance-expert**                                                                                     |

## What shipped

- **16 PHP backed enums** (`app/Enums/`) with a `HasValues` trait that generates the SQL
  lists for CHECK constraints. Enums are `varchar + named CHECK + PHP cast` — never native
  PG enums (transactional, evolvable).
- **17 migrations** with: denormalized `organization_id` + composite indexes on every tenant
  table; soft-delete on config/workflow tables; **hard delete** on the candidate-data chain
  (real deletion for RA 10173); **DB triggers** making `consent_records` + `audit_logs`
  append-only; partial unique index = one `live` rubric per competency; `untested ⇔ score
NULL` CHECK; ms-integer transcript timing.
- **16 models** with relationships, enum casts, jsonb→array casts, a `BelongsToOrganization`
  trait (relation + scope + creating-hook backfill), and model-layer immutability on
  consent/audit.
- **Consent**: immutable, hash-chained per org (`sha256(prev_hash || canonical_payload)`),
  chain computed in the model's creating hook under a row lock with `(org, sequence)` unique
  as the fork backstop. Verified by tests at both model and DB-trigger layers.
- **16 factories**, child factories derive `organization_id` from their parent so tenancy
  never drifts (asserted by an invariant test over the full graph).
- Seeder extended with a demo position + competencies (idempotent).
- `docs/erd.md` DBML ERD.

## Compliance review outcomes (talent-compliance-expert)

Verdict: schema "unusually strong for Phase 2." Two **must-fix-now** items implemented this
phase (cheap pre-data); the rest recorded here for their phase.

**Implemented now:**

- **M1 — consent withdrawal.** Added `consent_records.type` (`granted|withdrawn`) +
  `supersedes_consent_record_id`. Withdrawal is a new append-only event in the same hash
  chain (never a mutation of the grant); `type`/`supersedes` are included in the hashed
  canonical payload. `ConsentRecord::withdraw()` helper + test.
- **M2 — data-subject-rights audit actions.** Added `consent.withdrawn`,
  `candidate_data.access_fulfilled`, `candidate_data.erasure_requested`,
  `candidate_data.erased_on_request` to `AuditAction` (distinct from scheduled
  `candidate_data.purged`).

**Deferred (with a note) — build in the named phase:**

- **M3 / Phase 4** — purge job ordering: delete recording/transcript/eval/score/evidence
  rows (cascade off interview), `interview_id` on the surviving consent record goes NULL;
  never attempt to delete a consent record (trigger forbids). Add a purge test.
- **D1 / Phase 4–12** — store the consent-text bodies (versioned, like prompts) so
  `consent_text_version` always resolves to the exact words shown.
- **D2 / Phase 12** — record cross-border (PH↔SG) transfer basis (consent text or a
  `transfer_basis` field); counsel review.
- **D3 / Phase 4** — `interviews.legal_hold` / `legal_hold_until` + per-interview
  `retention_days` override; purge honors `interview.retention_days ?? org.retention_days`
  and skips holds.
- **D5 / Phase 8** — log-scrubbing must cover all verbatim-PII columns: `transcript_turns.text`,
  `evidence.quote`, `skill_scores.rationale`, `scorecards.narrative`, `evaluations.raw_response`.
- **D6 / Phase 4** — erasure must also delete the `affirmation_ref` audio object on R2 even
  though the consent record survives.
- **Phase 7** — enum-ize `process_audits.flagged_questions` `type`/`attribute`; one fixture
  per protected-attribute category; consider a `ProcessAuditRead` audit action.

## Decisions & deviations

- **Test DB switched to PostgreSQL** (`suri_testing`) — both experts flagged that SQLite
  can't exercise jsonb/CHECK/partial-index/triggers. CI `tests` workflow now runs a
  Postgres 16 service. (Revises the Phase 1 sqlite choice.)
- **Scorecards are hard-deleted** (cascade off evaluation), not soft-deleted as the
  architect's generic list suggested — a scorecard is derived candidate data and must be
  really deleted on purge (DPA). Same for the rest of the candidate-data chain.
- **rubric_questions: no soft delete** — questions are frozen with their rubric version;
  editing forks a new version (per interview-science-expert).
- **users: no soft delete yet** — deferred to Phase 8 (team management) to avoid churn.
- **Recommendation enum is evidence-framed** (`strong/mixed/limited_evidence`,
  `insufficient_coverage`) — never hire/no-hire (Product Principle 5).
- **No language/accent/fluency column exists anywhere** — structurally enforced.

## Deferred / follow-ups

- Phase 4 retention engine carries the largest deferred set (M3, D1, D3, D6).
- Consider GIN indexes on jsonb columns only when a query actually needs them (none in V1).
- Partitioning of `transcript_turns` (hash by `interview_id`) when row counts justify it —
  not done in V1; PK and index set chosen to keep the path open.

## Next

Phase 3 — Role & Rubric Engine (Position/Competency CRUD, `RubricDraftPrompt`, review
workflow, the 5 launch rubrics). **Do not start until this gate is confirmed.**
