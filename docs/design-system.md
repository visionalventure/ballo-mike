# Design system

Source of truth: `resources/css/app.css` (`@theme` tokens and component classes).

| Token | Value | Use |
|---|---|---|
| canvas / surface | #faf8f5 / #ffffff | page / cards and header |
| ink / muted | #1c1a19 / #5f5955 | text / secondary text |
| line | #e7e2dc | borders |
| accent / accent-strong | #7a2e3a / #5e222c | primary actions, focus |
| success / danger | #1f6b45 / #a3231f | state, always with text |
| font-display / font-sans | system serif / system sans | headings / everything else |
| radius control / card | 0.5rem / 0.875rem | |

Components: `.btn`, `.btn-quiet`, `.input`, `.label`, `.card`, `.badge`, `.badge-on`, `.nav-link`,
`.table`, `<x-layout>`, `<x-field>`.

Breakpoints are Tailwind defaults; design from 360px up. Targets are at least 44px. Focus is always
visible, there is a skip link, wide tables scroll inside a focusable region, and errors are tied to
fields with `aria-describedby`. No motion beyond colour transitions. A WCAG 2.2 AA audit is Phase 8;
this is not yet one.
