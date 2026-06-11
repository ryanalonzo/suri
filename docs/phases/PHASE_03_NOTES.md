# Phase 3 — Role & Rubric Engine (Notes)

**Status:** ✅ Gate passed (one human-in-the-loop item is Ryan's by design — see below)
**Branch:** `phase/03-rubric-engine`
**Date:** 2026-06-11

## Goal

Define a position → AI drafts a rubric from the job post (competencies + drill-down
question trees + signals, schema-validated) → expert reviews → live, with versioning. Plus
seed the launch rubric library. The moat.

## GATE — evidence

> From a pasted job post to a live, versioned rubric entirely in the UI; the 5 launch
> rubrics seeded and marked expert_reviewed.

| Gate element                       | Evidence                                                                                                                                                                                                                     |
| ---------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Job post → draft → reviewed → live | ✅ Demonstrated end-to-end: `DraftRubricJob` produces a v1 draft (`ai_drafted`); `RubricVersionService` promotes draft → expert_reviewed (reviewer recorded) → live. Same services back the UI controllers (feature-tested). |
| Entirely in the UI                 | ✅ Positions index/create/edit/show + rubric review screen (drill-down tree, BARS anchors, signals/red-flags) with draft/review/publish/fork actions. Controllers covered by feature tests.                                  |
| Versioned                          | ✅ Editing a live rubric forks v+1 (draft), copying the question tree; one live version per competency (DB partial unique index).                                                                                            |
| 5 launch rubrics seeded            | ✅ AWS, Laravel, PostgreSQL, ReactJS, VueJS + 3 demos (Accountant, HR Officer, Systems Analyst) = **8 positions/rubrics seeded** as human-authored drafts.                                                                   |
| Marked expert_reviewed             | ⏳ **Reserved for Ryan** per the kickoff ("I personally review and approve each"). Seeded as drafts; the review UI + workflow are live and tested — promotion is one click per rubric in-app.                                |
| Golden tests                       | ✅ `tests/Prompts`: 5 sample job posts validate against the schema + 7 semantic rules; expert PostgreSQL exemplar validates; negative cases (protected attribute, depth shortfall, bad anchors, dup slug) are rejected.      |
| Quality gates                      | ✅ **76 Pest** (214 assertions), 3 Vitest, Pint, ESLint, Prettier, tsc all green.                                                                                                                                            |

## What shipped

- **AI/prompt infrastructure** (first real use of the provider abstraction):
  `RubricDraftingProvider` contract + `AnthropicRubricDraftingProvider` (real, prompt-cached
  system block) + `FakeRubricDraftingProvider` (schema-valid, no key). Bound by config:
  Anthropic when a key is present, Fake otherwise — so dev/CI run key-free.
- **`RubricDraftPrompt`** (versioned, changelog): depth-not-delivery doctrine, Taglish
  concept anchors, BARS-as-observable-behavior, protected-attribute prohibition,
  content-validity tracing. Output contract = `app/Prompts/Schemas/rubric-draft.v1.json`.
- **`RubricDraftValidator`**: opis/json-schema structural pass + 7 semantic rules
  (slug uniqueness, depth coherence, criticality→depth coverage, anchor coherence,
  protected-attribute scan, weight sanity).
- **`RubricDraftPersister`**: recursive `follow_ups` tree-walk → competency + rubric +
  question tree (DB owns identity; model owns content).
- **`DraftRubricJob`** (queued, retry/backoff; no synchronous AI in requests).
- **`RubricVersionService`**: draft → expert_reviewed (attribution) → live (archives prior
  live); fork-for-edit deep-copies the tree at v+1.
- **CRUD + workflow**: Position/Competency controllers, form requests, org-scoped policies;
  rubric draft/review/publish/fork endpoints; `rubric.published` audit log.
- **UI** (per `docs/DESIGN_DIRECTION.md`): positions list/create/edit/show, draft-from-job-post
  panel, rubric review screen with the drill-down tree, BARS anchors, and verified/flag-toned
  signals. Sidebar "Positions" nav; reusable `Textarea` primitive.
- **Launch library** (`LaunchRubricSeeder`): 8 roles, each one fully-realised `must_verify`
  competency with a depth-1→2→3 tree and genuine Taglish anchors; PostgreSQL uses the
  expert-authored exemplar verbatim. Seeded as human-authored drafts; idempotent.

## Decisions & deviations

- **Review in the UI** (Ryan's call): launch rubrics seeded as **drafts**, promoted in-app —
  not auto-stamped `expert_reviewed`. This is the human-in-the-loop the kickoff mandates, so
  the gate's "marked expert_reviewed" is completed by Ryan, not the seeder.
- **Fakes + golden tests** (Ryan's call): no live Claude call this phase; the Anthropic
  provider is implemented and prompt-cached but unexercised until a key exists.
- **Nested `follow_ups` in the draft contract** (not flat parent-refs): the model can't mint
  stable IDs; the DB assigns identity on a tree-walk. (interview-science-expert.)
- **One competency per launch rubric** for now — genuine and depth-complete, but the experts
  will add competencies during review. Deepening the library is review-phase work.
- **Protected-attribute scan uses word-boundary regexes** after an early `'age'`-in-`'page'`
  false positive; the scan is intentionally conservative (flags route to compliance).

## Deferred / follow-ups

- **Compliance pass on the 3 non-tech rubrics** (HR Officer especially) with
  talent-compliance-expert before they go live — wording was authored to avoid protected
  attributes and passes the validator, but the kickoff calls for an explicit review.
- **Live Claude verification** of `RubricDraftPrompt` once an `ANTHROPIC_API_KEY` is
  available; re-baseline golden fixtures if the prompt is tuned.
- Manual competency-add UI is minimal (endpoint exists; the rich editor is review-phase).
- Inline draft-status polling/toast when a queued draft lands (currently a flash + reload).

## Next

Phase 4 — Interviews, Consent & Recording Intake (incl. the retention engine carrying the
Phase 2 deferred items M3/D1/D3/D6). **Do not start until this gate is confirmed.**
