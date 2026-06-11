# SURI — Design Direction

> Design authority. The `frontend-design-expert` skill decides UI/UX; this file is the
> living source of truth for visual direction. **Ryan updates this on the fly — always
> read it before building UI.** Seeded in Phase 1 from the partner-pitch aesthetic; treat
> as a starting point, not law.

## Voice & feel

SURI examines and scrutinizes. The interface should feel like a **calm, precise analyst's
desk** — evidence-grade, trustworthy, never flashy. Benchmarks: Linear (information
density, keyboard-first), Stripe (clarity, progressive disclosure), Vercel (purposeful
whitespace). Explicitly **not** generic-AI aesthetics: no Inter, no purple gradients, no
cookie-cutter SaaS hero.

The product judges people's livelihoods. The UI must read as **fair, sober, and
auditable** — confidence without swagger.

## Color

Semantic, restrained. One primary action color; grays for structure; status colors carry
meaning (they are part of the product's trust model, not decoration).

| Token                        | Light                            | Role                                             |
| ---------------------------- | -------------------------------- | ------------------------------------------------ |
| `paper` / background         | cool slate paper `#F6F7F9`       | app canvas                                       |
| `ink` / foreground           | near-black slate `#15181D`       | primary text                                     |
| `primary` (ink blue)         | `#1E3A8A` → `#2547B0`            | primary actions, links, focus                    |
| `verified` (green)           | `#15803D`                        | Verified skill, pass, consent captured           |
| `weak` (amber)               | `#B45309`                        | Weak / partial coverage                          |
| `flag` / `destructive` (red) | `#B91C1C`                        | Flags, Untested, danger, illegal-question alerts |
| `muted`                      | slate `#E4E7EC` / text `#5B6472` | borders, secondary text, structure               |

Rules:

- **Score semantics are sacred:** verified-green / weak-amber / flag-red mean the same
  thing everywhere. Never reuse them decoratively.
- Dark mode is first-class (Raycast-grade). Keep the same semantics; shift the canvas, not
  the meaning.
- Max ~5 colors per view excluding grays.

## Typography

Three families, each with a job:

- **Bricolage Grotesque** — display & headings (page titles, section heads). Characterful,
  editorial, signals "examined."
- **Instrument Sans** — body, UI labels, forms. The workhorse.
- **JetBrains Mono** — transcripts, quotes, timestamps, scores, code, any
  evidence/verbatim text. Monospace = "this is the literal record."

Get the **type scale right before color**. Modular scale ~1.25. Limit to 3–4 sizes per
view. Hierarchy via weight and size, not color.

## Layout & motion

- App shell: persistent left **sidebar** nav + **page-header** pattern (title, optional
  description, right-aligned actions) + content. Sticky header.
- CSS Grid for page layout, Flexbox for component internals. Mobile-first.
- Spacing on Tailwind's 4px scale; generous whitespace — density stays scannable.
- Motion is functional only: 150–300ms interactions, 300–500ms layout shifts. Respect
  `prefers-reduced-motion`.
- **Skeletons over spinners.** Every view handles loading / empty / error / populated.
- **Empty states are first impressions** — helpful and actionable, never a blank panel.

## Product-specific UI principles (from CLAUDE.md)

These are not stylistic — they are product law expressed in UI:

1. **Live output is neutral.** During an interview the recruiter sees notes, probes, and
   coverage — **never candidate scores**. Scores appear only post-interview. Build live and
   post-interview surfaces as visually distinct modes so a score can never leak into live.
2. **Evidence or it didn't happen.** Every score links to a quote + timestamp. Evidence
   (mono) deep-links into the transcript. No score renders without its evidence affordance.
3. **Honest coverage.** Verified / Weak / Untested chips are always visible and truthful.
   Never imply coverage that didn't happen.
4. **AI assists; humans decide.** Copy never says SURI "decided" or "rejected." It
   surfaces evidence and recommendations; the employer decides. Audit this in every copy
   review.
5. **Score substance, not English.** Nothing in the UI rates language, accent, or fluency.
   Taglish is shown faithfully and never flagged as a defect.
6. **Consent first.** No recording/transcription UI is reachable without a captured consent
   state surfaced in the flow.

## Component conventions

- TypeScript strict, no `any`. Explicit prop interfaces. Components < 200 lines.
- Toasts (sonner) for async outcomes — success / error / loading. Not for validation
  errors (those render inline under the field).
- Use the shadcn/radix primitives already in the kit; compose, don't fork.
- Keyboard-complete for every interaction; WCAG 2.1 AA minimum.
