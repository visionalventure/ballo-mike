# Implementation status

## Phase 0: complete, awaiting Gate 0 approval (2026-12-28)
- Registration (no account enumeration), email verification, sign-in with throttling, password reset,
  TOTP with recovery codes, session list and revoke, sign-in email, suspension enforcement.
- Eight roles; permissions deny by default; two-factor mandatory for staff.
- Append-only audit log (database trigger) and viewer.
- Countries: backend entry, jurisdiction rules, legal-approval gate (also a database constraint),
  categories per country. All pulled forward from Phase 6 at the owner's request.
- Docker development and production configuration, CI workflow, design tokens.

## Verified locally
59 Pest tests (224 assertions) on PostgreSQL 17; Pint; PHPStan level 6; composer and npm audits clean at
install; production images build and the production stack boots; browser walkthrough of the main flows,
including no horizontal overflow at 360px on four pages.

## Not verified
CI has never run (nothing pushed). No deployment, TLS, load, penetration or accessibility audit.
Real mail delivery untested (local Mailpit only).

## Deviations from the specification
Livewire and Alpine arrive with Phase 1. Meilisearch, object storage, ClamAV and the media worker are
added in Phases 2 and 3, when something uses them.
