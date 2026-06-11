# Phase 1 — Foundations & Scaffold (Notes)

**Status:** ✅ Gate passed
**Branch:** `phase/01-foundations`
**Date:** 2026-06-11

## Goal

Production-grade Laravel 12 + Inertia v2 + React 19 (TS strict) + Tailwind v4 skeleton:
invite-only auth, a designed app shell, `config/suri.php` with provider keys, demo
seeders, Horizon, and CI running Pest + Vitest with Pint/ESLint/typecheck gates.

## GATE — evidence

> Fresh clone → `composer setup` → migrate/seed → login → green CI on first PR.

| Gate element                | Evidence                                                                                                                                                                      |
| --------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `composer setup` bootstraps | Ran clean: install → key:generate → `migrate:fresh --seed --force` → storage:link → npm install → build. Script added to `composer.json`.                                     |
| migrate/seed                | `migrate:fresh --seed` green on PostgreSQL; demo org + admin + recruiter seeded.                                                                                              |
| Login works                 | `Auth::attempt` succeeds for `recruiter@suri.test` / `admin@suri.test` (pw `password`); wrong password rejected. `GET /login` → 200; guest `GET /dashboard` → 302 → `/login`. |
| Invite-only enforced        | `GET /register` → **404** (route gated by `config('suri.registration_enabled')`, default false).                                                                              |
| Quality gates green         | Pint ✅, Pest **31 passed (78 assertions)** ✅, Vitest **3 passed** ✅, ESLint ✅, `tsc --noEmit` ✅, Prettier ✅.                                                            |
| CI                          | `.github/workflows/{lint,tests}.yml` run the full gate on push to `phase/**` + all PRs. (Runs on first PR.)                                                                   |

## What shipped

- **Scaffold:** official Laravel React starter kit (Inertia v2 + React 19 + TS strict +
  Tailwind v4), merged into the repo over the existing constitution/docs.
- **Data layer:** PostgreSQL (`suri` db), Redis via **predis** for cache/queue/session,
  **Horizon** installed.
- **Auth:** Fortify-style controller auth from the kit; public registration disabled
  (invite-only) and gated by config; login / password reset / email verification intact.
- **Config:** `config/suri.php` (transcription + evaluation providers/models, R2 storage,
  DPA/compliance knobs, registration toggle). `.env` / `.env.example` carry all SURI keys.
- **App shell:** SURI brand tokens + 3-font system (Bricolage Grotesque / Instrument Sans /
  JetBrains Mono), semantic score colors (verified/weak/flag), reusable `PageHeader`, a
  **sonner** toast system bridged to Laravel flash messages, SURI-branded dashboard with
  honest zero-states.
- **Design:** `docs/DESIGN_DIRECTION.md` seeded (design authority going forward).
- **Models/migrations:** minimal `organizations` + `users.organization_id` + `users.role`
    - 2FA-ready columns; `Organization`/`User` models, factories, idempotent demo seeder.
- **Testing/CI:** Pest installed (replacing bare PHPUnit), Vitest + Testing Library wired;
  `composer setup`/`composer test` scripts; husky + lint-staged pre-commit (Pint, ESLint,
  Prettier, typecheck).

## Decisions & deviations

- **npm, not pnpm** (Ryan's call). Lockfile + CI use npm.
- **Starter kit over hand-wiring** (Ryan: "best and most secure") — uses maintained,
  Fortify-based auth rather than rolled-by-hand authentication.
- **PostgreSQL 18 local / 16 in plan** — building on 18 (backward compatible). CI tests run
  on in-memory **SQLite** (per `phpunit.xml`) for speed and no service dependency.
- **2FA-ready, not 2FA-built** — added Fortify-compatible `two_factor_*` columns (hidden in
  serialization) so enrollment is a drop-in later. No enrollment UI this phase.
- **Minimal `organizations` table now** — Phase 1's plan names a "demo org + demo recruiter"
  seeder, so a thin orgs table + `organization_id`/`role` were added to make login
  org-scoped. **Phase 2 extends (does not replace) this** with the full domain model.
- Fixed pre-existing starter-kit type errors (Inertia v2 `useForm` `FormDataType`
  constraint; `mixBlendMode` cast) and silenced a PHP 8.5 MySQL-constant deprecation in
  `config/database.php` so the suite is clean.

## Deferred / follow-ups

- `npm audit` reports vulnerabilities in transitive dev deps — run `@dependency-auditor`
  in a hardening pass (not blocking Phase 1).
- Move the test DB to PostgreSQL when Phase 2 introduces `jsonb` columns (SQLite won't
  exercise pgsql-specific schema).
- Sidebar tokens left near-neutral; revisit brand tint if desired.
- `register.tsx` page kept (unreached) for reuse by the Phase 8 invitation flow.

## Next

Phase 2 — Domain Model & Migrations. **Do not start until this gate is confirmed.**
