# SURI — Entity Relationship Diagram (V1)

Generated for Phase 2 (Domain Model & Migrations). Notation: [DBML](https://dbml.dbdiagram.io)
— paste into <https://dbdiagram.io> to render. Enums are stored as `varchar + CHECK` in
PostgreSQL and cast to PHP backed enums (see `app/Enums/`); they are written as `enum` here
for clarity.

Conventions: every tenant table carries a denormalized `organization_id` (indexed) for
single-column tenant scoping. Soft-deleted tables have `deleted_at`. The candidate-data
chain (recordings → … → scorecards) is **hard-deleted** on retention purge; `consent_records`
and `audit_logs` are **append-only** (DB triggers). Audio timing is integer milliseconds.

```dbml
// ─────────────────────────────────────────── Enums
Enum user_role { admin; recruiter }
Enum invitation_status { pending; accepted; revoked; expired }
Enum position_status { draft; open; closed; archived }
Enum competency_criticality { must_verify; should_verify; nice_to_have }
Enum rubric_status { draft; expert_reviewed; live; archived }
Enum rubric_source { ai_drafted; human_authored }
Enum interview_mode { uploaded; live }
Enum interview_status { draft; consented; recorded; transcribing; evaluating; complete; archived; failed }
Enum consent_method { candidate_link; recruiter_attested }
Enum consent_type { granted; withdrawn }
Enum transcript_pass { live; final }
Enum speaker { interviewer; candidate }
Enum evaluation_status { queued; running; succeeded; failed; superseded }
Enum skill_status { verified; weak; untested }
Enum signal_type { expected_signal; red_flag }
Enum recommendation { strong_evidence; mixed_evidence; limited_evidence; insufficient_coverage }

// ─────────────────────────────────────────── Tenancy & access
Table organizations {
  id bigint [pk]
  name varchar
  slug varchar [unique]
  status varchar [note: 'active|suspended']
  retention_days smallint [null, note: 'per-org retention; <= config hard cap']
  settings jsonb [null]
  created_at timestamptz
  updated_at timestamptz
  deleted_at timestamptz [null]
}

Table users {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id, null]
  name varchar
  email varchar [unique]
  role varchar [note: 'admin|recruiter']
  two_factor_secret text [null]
  two_factor_recovery_codes text [null]
  two_factor_confirmed_at timestamptz [null]
  email_verified_at timestamptz [null]
  created_at timestamptz
  updated_at timestamptz
}

Table invitations {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  invited_by_user_id bigint [ref: > users.id, null]
  email varchar
  role varchar
  status varchar
  token_hash varchar [unique, note: 'hashed single-use token']
  expires_at timestamptz
  accepted_at timestamptz [null]
  indexes { (organization_id, email) [unique] }
}

// ─────────────────────────────────────────── Roles & rubric engine (the moat)
Table positions {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  created_by_user_id bigint [ref: > users.id, null]
  title varchar
  description text [null]
  job_post text [null, note: 'pasted source -> rubric draft + validity trace']
  status varchar
  deleted_at timestamptz [null]
}

Table competencies {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  position_id bigint [ref: > positions.id]
  name varchar
  slug varchar
  description text [null]
  criticality varchar [note: 'must_verify|should_verify|nice_to_have -> aggregation weight']
  weight smallint [note: '1-100, tiebreak within criticality tier']
  job_post_reference text [null, note: 'content-validity trace']
  display_order smallint
  deleted_at timestamptz [null]
  indexes { (position_id, slug) [unique] }
}

Table rubrics {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  competency_id bigint [ref: > competencies.id]
  parent_rubric_id bigint [ref: > rubrics.id, null, note: 'previous version this forked from']
  version smallint
  status varchar
  source varchar [note: 'ai_drafted cannot reach expert_reviewed without a reviewer']
  scoring_guide jsonb [null, note: 'BARS anchors']
  model_answers jsonb [null]
  reviewed_by bigint [ref: > users.id, null]
  reviewed_at timestamptz [null]
  review_notes text [null]
  changelog text [null]
  deleted_at timestamptz [null]
  indexes {
    (competency_id, version) [unique]
    (competency_id) [unique, note: 'PARTIAL WHERE status=live: one live version per competency']
  }
}

Table rubric_questions {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  rubric_id bigint [ref: > rubrics.id]
  parent_question_id bigint [ref: > rubric_questions.id, null, note: 'drill-down tree']
  depth_level smallint [note: '1 claim / 2 method / 3 judgment']
  question_text text
  read_aloud_text text [null]
  intent text [null]
  expected_signals jsonb [null, note: 'concept anchors incl. Taglish forms']
  red_flags jsonb [null]
  model_answer jsonb [null]
  trigger_condition varchar [null]
  display_order smallint
}

// ─────────────────────────────────────────── Interview chain
Table interviews {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  position_id bigint [ref: > positions.id]
  owner_user_id bigint [ref: > users.id, null]
  candidate_name varchar [note: 'minimal PII by design']
  candidate_email varchar [null]
  mode varchar
  status varchar
  scheduled_at timestamptz [null]
  completed_at timestamptz [null]
  deleted_at timestamptz [null, note: 'soft delete = hide, NOT a purge']
}

Table consent_records {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  interview_id bigint [ref: > interviews.id, null, note: 'nullOnDelete: survives interview purge']
  type varchar [note: 'granted|withdrawn — withdrawal is a new event, never a mutation']
  supersedes_consent_record_id bigint [ref: > consent_records.id, null, note: 'grant a withdrawal revokes']
  method varchar
  candidate_name varchar
  candidate_email varchar [null]
  consent_text_version varchar
  locale varchar [note: 'tl|en']
  ip_address inet [null]
  user_agent text [null]
  affirmation_ref varchar [null, note: 'R2 key of recorded verbal affirmation']
  payload jsonb [note: 'canonical snapshot that was hashed']
  prev_hash char(64) [null]
  hash char(64) [unique]
  sequence bigint
  consented_at timestamptz
  Note: 'Immutable + hash-chained per org (DB trigger blocks UPDATE/DELETE)'
  indexes { (organization_id, sequence) [unique] }
}

Table recordings {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  interview_id bigint [ref: > interviews.id]
  consent_record_id bigint [ref: > consent_records.id, note: 'NOT NULL restrictOnDelete: no recording without consent']
  storage_disk varchar
  storage_key varchar [note: 'R2 object key, never a URL']
  original_filename varchar [null]
  mime_type varchar [null]
  size_bytes bigint [null]
  checksum_sha256 char(64) [null]
  duration_ms int [null]
  channels smallint [note: '1 room-mic, 2 split (Phase 10)']
  channel_map jsonb [null]
  sample_rate int [null]
  pass1_completed_at timestamptz [null]
  pass2_completed_at timestamptz [null]
}

Table transcript_turns {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  interview_id bigint [ref: > interviews.id]
  recording_id bigint [ref: > recordings.id, null]
  pass varchar [note: 'live|final']
  speaker varchar [note: 'interviewer|candidate']
  turn_index int
  started_ms int [note: 'ms from recording start']
  ended_ms int [note: 'CHECK ended_ms >= started_ms']
  text text [note: 'sensitive — never logged']
  confidence real [null]
  indexes {
    (interview_id, pass, turn_index)
    (interview_id, started_ms)
  }
}

// ─────────────────────────────────────────── Evaluation & scoring
Table evaluations {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  interview_id bigint [ref: > interviews.id]
  status varchar
  transcript_pass varchar [note: 'final (Pass 2)']
  rubric_set_snapshot jsonb [null, note: 'exact pinned rubric versions scored']
  prompt_version varchar [null]
  bluff_prompt_version varchar [null]
  model varchar [null]
  provider varchar [null]
  raw_response jsonb [null, note: 'audit: verbatim model output']
  schema_valid boolean
  input_tokens int [null]
  output_tokens int [null]
  audio_seconds int [null]
  cost_centavos bigint [null]
  latency_ms int [null]
  idempotency_key varchar [unique]
  error text [null]
  started_at timestamptz [null]
  finished_at timestamptz [null]
}

Table skill_scores {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  evaluation_id bigint [ref: > evaluations.id]
  competency_id bigint [ref: > competencies.id]
  score decimal(4,2) [null, note: 'CHECK: NULL iff status=untested']
  status varchar [note: 'verified|weak|untested']
  depth_level_reached smallint [null]
  confidence varchar [null, note: 'model evidentiary confidence — NOT a scoring input']
  weight_applied smallint [null, note: 'frozen effective weight, reproducible aggregation']
  rationale text [null]
  indexes { (evaluation_id, competency_id) [unique] }
}

Table evidence {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  skill_score_id bigint [ref: > skill_scores.id]
  transcript_turn_id bigint [ref: > transcript_turns.id, note: 'deep-link scorecard <-> transcript']
  quote text [note: 'exact substring of the turn']
  start_ms int [null]
  end_ms int [null]
  why_it_matters text
  signal_type varchar [note: 'expected_signal|red_flag']
  depth_level smallint [null]
  Note: 'Append-only'
}

Table scorecards {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  evaluation_id bigint [ref: > evaluations.id, unique]
  overall_score decimal(4,1) [null, note: 'criticality-weighted over TESTED competencies; NULL if none tested']
  overall_basis jsonb [null, note: 'computation breakdown']
  recommendation varchar [note: 'evidence-framed, never hire/no-hire']
  recommendation_rationale text [null]
  coverage_complete boolean
  must_verify_tested smallint
  must_verify_total smallint
  narrative text [null]
}

Table process_audits {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  evaluation_id bigint [ref: > evaluations.id, unique]
  must_verify_covered smallint
  must_verify_total smallint
  avg_drill_depth decimal(2,1) [null]
  talk_time jsonb [null, note: '{interviewer_ms, candidate_ms, ratio}']
  flagged_questions jsonb [null, note: 'protected-attribute/leading flags — interviewer coaching, isolated from scoring']
  coaching_notes text [null]
  prompt_version varchar [null]
  model varchar [null]
}

// ─────────────────────────────────────────── Audit
Table audit_logs {
  id bigint [pk]
  organization_id bigint [ref: > organizations.id]
  user_id bigint [ref: > users.id, null]
  action varchar
  subject_type varchar [null]
  subject_id bigint [null]
  ip_address inet [null]
  user_agent text [null]
  context jsonb [null, note: 'metadata only — no PII / transcript text']
  created_at timestamptz
  Note: 'Append-only (DB trigger blocks UPDATE/DELETE)'
  indexes {
    (organization_id, created_at)
    (organization_id, subject_type, subject_id)
  }
}
```

## Lifecycle & deletion summary

- **Soft delete** (`deleted_at`, recoverable): organizations, positions, competencies,
  rubrics, interviews. Soft-deleting an interview hides it — it is **not** a purge.
- **Hard delete** (real deletion on retention purge, cascade from interview/recording):
  recordings, transcript_turns, evaluations, skill_scores, evidence, scorecards,
  process_audits. RA 10173 requires deletion to be real.
- **Append-only** (immutable, survive purge): consent_records, audit_logs.
- **Rubric versioning:** editing a `live` rubric forks `version+1` (status `draft`); a
  partial unique index allows at most one `live` version per competency. Evaluations pin the
  exact versions scored via `rubric_set_snapshot`.
