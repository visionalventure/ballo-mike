# Implementation status

## Phase 1: complete, awaiting Gate 1 approval (2026-12-28)
- Per country, from the backend: regions, counties, cities, categories and services.
- Listings: draft, autosave with version-conflict protection, rates in the country currency, contact
  details (encrypted, shown only on request), preview, review, publish, pause, archive, expiry.
- Publication state machine with history and audit entries; moderation queue with reasons.
- Agencies: registration and moderator approval, invitations, managers. A listing joins only when its
  own person accepts, and only that person publishes it or sees or edits its contacts.
- Public home, browse, country and city pages, listing and agency pages, about, safety, questions,
  cookies, sitemap, robots. Operator-written terms, privacy and contact pages, with consent records.

**Publishing needs verification that does not exist yet.** Where a country requires age or identity
checks, no real listing can be published until Phase 2 adds the provider workflow.

Verified: 107 Pest tests (410 assertions), Pint, PHPStan level 6, and a browser run from empty database
to published listing (verification records created by the test script), with no console or CSP errors
and no horizontal overflow at 360px on five pages. No accessibility audit, load or penetration test.

## Phase 0: complete
- Registration (no account enumeration), email verification, sign-in with throttling, password reset,
  TOTP with recovery codes, session list and revoke, sign-in email, suspension enforcement.
- Eight roles; permissions deny by default; two-factor mandatory for staff.
- Append-only audit log (database trigger) and viewer.
- Countries: backend entry, jurisdiction rules, legal-approval gate (also a database constraint),
  categories per country. All pulled forward from Phase 6 at the owner's request.
- Docker development and production configuration, CI workflow, design tokens.

## Not verified
No deployment, TLS, load, penetration or accessibility audit. Real mail delivery untested (local
Mailpit only). Agency screens are covered by HTTP tests, not by the browser run.

## Deviations from the specification
Meilisearch, object storage, ClamAV and the media worker are
added in Phases 2 and 3, when something uses them.
