# Implementation status

## Decision emails and account settings (2026-12-29)
Owners and agencies are emailed about decisions (never once their account is closed), staff get a twice
daily count of what is waiting, and people can change their name, WhatsApp number and email. A new
address is used only after its link is followed.

## Team and safety admin (2026-12-29)
Super administrators record the safety roles and each country's emergency details, and give or remove
moderator and verification access. Run the roles seeder after deploying, for `team.manage`.

## Phase 4 (lightweight): reporting and takedown (2026-12-28)
See decisions/0005. Verified: 181 Pest tests, Pint, PHPStan and a browser run including the urgent email.
Reviews and restrictions from the original brief were left out at the owner's request for something light.

## "Online now" (2026-12-28)
Off until the listed person turns it on for a listing. Online means signed in and active in the last
15 minutes; visitors never see a time, nothing is recorded for people who have not opted in, and
signing out or opting out clears it. Verified: 172 Pest tests, Pint, PHPStan and a browser run.

## Listing tiers, stage 1 (2026-12-28)
Staff-assigned placement per country, no money; see vip-tiers-plan.md. Verified: 168 Pest tests, Pint,
PHPStan and a browser run. Not verified: concurrent assignment under load (the limit relies on a row
lock, tested one request at a time). Run the roles seeder after deploying, for `tiers.manage`.

## Phase 3: search built, Gate 3 awaiting approval (2026-12-28)
Owner moved to search after Phase 2. Text search, filters, suggestions, saved searches and email
alerts; see decisions/0004. Verified: 159 Pest tests (search tests against a real Meilisearch), Pint,
PHPStan and a browser run. Not verified: production containers, load, relevance on real content. Not
done: map discovery. Trust and safety (Phase 4), including a public report button, is still to build.

## Phase 2: listing photos built, Gate 2 awaiting approval (2026-12-28)
Upload, scan, processing, duplicate flag and moderator review; see decisions/0003. Verified: 144 Pest
tests, Pint, PHPStan, a browser run with a real ClamAV and media worker, and the real scanner detecting
the EICAR test file. Not verified: the production containers for scanner and worker, and load. Not done:
object storage and external verification providers.

## Sign-up flow: built (2026-12-28)
Account choice (own profile with quick or full set-up, agency, browsing), per-country gender options,
date of birth and age, saved profiles, agency-prepared drafts. Verified: 129 Pest tests, Pint, PHPStan
and a browser run from sign-up to published profile. Not done: the profile photo step, plans and payment,
and listing photos on the sign-up side panel. The interface is now dark, after the owner's screenshots.

## Phase 2: identity check done; listing photos not started (2026-12-28)
Registration asks for country and WhatsApp number. Staff check photo ID in the backend and approve the
account; see decisions/0002. Verified: 119 Pest tests, Pint, PHPStan, and a browser run including upload
and approval with no test-script shortcuts. Listing photos, their scanning and object storage remain.

## Phase 1: complete, awaiting Gate 1 approval (2026-12-28)
- Per country, from the backend: regions, counties, cities, categories and services.
- Listings: draft, autosave with version-conflict protection, rates in the country currency, contact
  details (encrypted, shown only on request), preview, review, publish, pause, archive, expiry.
- Publication state machine with history and audit entries; moderation queue with reasons.
- Agencies: registration and moderator approval, invitations, managers. A listing joins only when its
  own person accepts, and only that person publishes it or sees or edits its contacts.
- Public home, browse, country and city pages, listing and agency pages, about, safety, questions,
  cookies, sitemap, robots. Operator-written terms, privacy and contact pages, with consent records.

Age and identity checks are now done in-house (Phase 2). Countries that require `business` or `listing`
checks still cannot publish: nothing grants those.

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
