# SURI — Claude Code Kickoff Prompt

Paste everything below the line into Claude Code from the project root (the directory
containing CLAUDE.md). Run one phase per session; start each later session with the
SESSION-START prompt at the bottom.

---

## SESSION 1 — PROJECT KICKOFF (paste this)

You are starting SURI, a funded, long-term production product. Before writing any code:

1. Read `CLAUDE.md` in full — it is the project constitution. Product Principles,
   Architecture Rules, and Compliance & Security Rules are non-negotiable.
2. Read `docs/SURI_V1_PLAN.md` — we build V1 in 12 gated phases, one phase per session.
3. Read the three project agents in `.claude/agents/` (hr-recruitment-expert,
   interview-science-expert, talent-compliance-expert) so you know when to delegate.
   My global skills (backend-architect, frontend-design-expert, cybersecurity-expert,
   qa-expert, compliance-officer, researcher) also apply.
4. Design authority: the frontend-design-expert skill decides all UI/UX. Create
   `docs/DESIGN_DIRECTION.md` when we reach the first UI work, seeded from the partner
   pitch aesthetic described in CLAUDE.md. I will update design direction on the fly —
   always check that file before building UI.

Today we execute **Phase 1 — Foundations & Scaffold** only.

Process for this and every phase:

- First, restate the phase goal and GATE in your own words, then present a short build
  plan (files, migrations, packages, risks) and wait for my go.
- Implement in small, reviewable steps. Tests alongside code, not after.
- Anything ambiguous: ask once, with a recommendation, rather than assuming.
- Finish by demonstrating the GATE, writing `docs/phases/PHASE_01_NOTES.md`
  (what shipped, decisions, gate evidence), and listing anything deferred.
- Do NOT start Phase 2.

Environment notes:

- PHP 8.3 + Laravel 12, PostgreSQL 16 local, Redis local, Node 20+, pnpm.
- Create `.env.example` with all SURI\_\* keys from CLAUDE.md; never commit real keys.
- Git: conventional commits; one feature branch per phase (`phase/01-foundations`).

Begin with the Phase 1 plan.

---

## SESSION-START PROMPT (every later session)

Continue SURI. Read `CLAUDE.md`, `docs/SURI_V1_PLAN.md`, and the latest
`docs/phases/PHASE_NN_NOTES.md`. Confirm the previous phase's GATE evidence exists; if
it does, present the plan for the next phase and wait for my go. If it doesn't, list
exactly what's missing from the gate and finish that first. Check
`docs/DESIGN_DIRECTION.md` before any UI work — I update it on the fly.

---

## PHASE-SPECIFIC REMINDERS (paste with the matching session)

- **Phase 3:** Seed rubrics for AWS / Laravel / PostgreSQL / ReactJS / VueJS are drafted
  by interview-science-expert but I (Ryan) personally review and approve each before they
  are marked expert_reviewed — queue them for me one at a time.
- **Phase 5:** I will provide 3 real Taglish mock-interview recordings as fixtures before
  this session. Do not substitute synthetic audio.
- **Phase 6:** The GATE is the product. The golden suite (bluffer scores ≤4 with evidence;
  Taglish expert within 1 point of English equivalent) must fully pass. If it partially
  passes, we iterate prompts in this session — we do not move on.
- **Phase 11:** Run the streaming STT bench (OpenAI Realtime vs Speechmatics vs Deepgram
  on our fixtures) and show me the comparison table BEFORE implementing the provider.
- **Phase 12:** Payment provider (Xendit vs PayMongo) is a research spike with a
  recommendation — I decide. Legal pack goes to external counsel; prepare the handoff doc.
