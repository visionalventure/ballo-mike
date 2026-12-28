# Design system

Source of truth: `resources/css/app.css` (`@theme` tokens and component classes).

Dark only, following the owner's reference screenshots.

| Token | Value | Use |
|---|---|---|
| canvas / surface / raised | #111113 / #19191c / #212125 | page / cards / fields, hover |
| ink / muted | #f2f0ef / #a9a6a3 | text / secondary text |
| line / field | #303036 / #6e6e77 | dividers / control borders |
| accent / accent-strong | #b31328 / #8f0f20 | primary actions (white text), selection |
| accent-soft | #ff6b7f | accent-coloured text and focus rings on dark |
| success / danger | #5fd39a / #ff8f87 | state, always with text |
| font-display / font-sans | system serif / system sans | profile names / everything else |
| radius control / card | 0.375rem / 0.625rem | |

Components: `.btn`, `.btn-quiet`, `.input`, `.label`, `.card`, `.badge`, `.badge-on`, `.nav-link`,
`.eyebrow`, `.table`, `<x-layout>`, `<x-field>`, `<x-steps>`.

Breakpoints are Tailwind defaults; design from 360px up. Targets are at least 44px. Focus is always
visible, there is a skip link, wide tables scroll inside a focusable region, and errors are tied to
fields with `aria-describedby`. No motion beyond colour transitions. A WCAG 2.2 AA audit is Phase 8;
this is not yet one.

Listings show as portrait photo cards (`.listing-grid`), with places for one country in a side column, `.chip` quick filters and `.pill` photo labels. Cards never print contact details; "Show contact" posts to the rate-limited reveal.
