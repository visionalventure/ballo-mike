# Initial Assessment (Phase -1)

Date: 2026-12-28. Status: awaiting Gate -1 approval. No application code exists.

## 1. Product understanding
A directory where adults (individually or through an agency) publish moderated listings for lawful
companionship services, found by location and category. Trust comes from age/identity verification,
human moderation, reporting, and honest badge meanings. Revenue would come from labelled placements and
subscriptions. The platform does not broker, book or take a cut of services. This replaces a
WordPress/EscortWP site.

## 2. Repository and environment findings
| Item | Finding |
|---|---|
| Repository | Empty: no commits, files, branches or CI. **Visibility: public** |
| Legacy WordPress site, data, branding | Not provided. Nothing to inspect or migrate yet |
| PHP | 8.3.6 with pdo_pgsql, redis, sodium, gd, intl, pcntl, exif; Argon2id available |
| Node / npm | 22.24.0 / 10.9.9 |
| PostgreSQL / Redis clients | 16.16 / 7.0.15 |
| Docker / Compose | 29.10.2 / 5.8.1; daemon not running (starting it is untested) |
| Deployment infrastructure | None for this project |

## 3. Assessment of the proposed architecture
The modular monolith (Laravel, Livewire, PostgreSQL, Meilisearch, Redis) fits. Changes recommended:

1. **Replace MinIO.** Its community repository is reported archived (April 2026). Use SeaweedFS
   locally, behind Laravel's S3 driver. Verify at Phase 0.
2. **PHP 8.4 in containers.** Pest 5 requires PHP 8.4; the host has 8.3.
3. **Livewire 4**, the current major.
4. **Hosting is open.** Hetzner's terms bar "pornographic or obscene material" (section 8.2).
   See `payment-provider-eligibility.md`.
5. **Meilisearch is a projection**, never the authority. Every result is re-checked against PostgreSQL
   publication state before rendering.

## 4. Recommended versions
Latest releases seen on Packagist/npm on 2026-12-28. Exact pins and audit happen at Phase 0.

| Component | Version |
|---|---|
| PHP | 8.4 |
| laravel/framework | 13.49 |
| livewire/livewire | 4.4 |
| laravel/fortify, horizon, scout, sanctum | 1.45, 5.52, 11.11, 4.5 |
| spatie/laravel-permission | 8.6 (UUID configuration) |
| intervention/image | 4.4 |
| pestphp/pest, larastan, pint | 5.5, 3.16, 1.33 |
| tailwindcss, alpinejs, vite, vitest | 4.3, 3.17, 8.4, 5.1 |
| PostgreSQL | 17 |
| Redis, Meilisearch, ClamAV, Nginx | pin current stable images at Phase 0 (not checked) |

## 5. Main technical risks
| Risk | Mitigation |
|---|---|
| Broken access control between owners and agencies | Deny-by-default policies, scoped queries, isolation tests per resource |
| Hostile image uploads | Quarantine, scan, pixel limits, re-encode in an isolated worker without network |
| Unpublished profiles leaking via search, cache, sitemap or media URL | One publication predicate; synchronous de-listing; short-lived signed URLs |
| Verification badge drifting from what was checked | Badges derived from verification records, with expiry; never a stored flag set by hand |
| Photos not showing the verified person | Human review; automated face matching is excluded by the specification |
| Sensitive data exposure (identity, location, contact) | No raw ID storage, field encryption, log redaction, coarse location only |
| Scope size | Phase gates; a working vertical slice before breadth |

## 6. Legal and safety dependencies (these block launch)
1. **Target countries are unknown.** Nothing can be enabled until named and reviewed by local counsel.
2. **Legality of advertising.** In several countries prostitution, or advertising it, is an offence that
   can reach the site operator. See `jurisdiction-compliance.md`.
3. **Payments.** Stripe prohibits this category by name. No provider is confirmed.
4. **Hosting, CDN, email and verification vendors** must each accept the business in writing.
5. **Trafficking and child-safety operations:** a named responsible person, trained moderators,
   an escalation route to law enforcement or a hotline, and lawful evidence handling.
6. **Data protection:** registration or officer duties may apply where users are located.

## 7. Database architecture
See `database-schema.md` and `erd.md`.

## 8. Proposed directory structure
    app/Domain/{Identity,Users,Profiles,Agencies,Verification,Locations,Services,Media,Search,
                Reviews,Reporting,Moderation,Billing,Notifications,Compliance,Administration,Audit,Api}/
        Models/ Actions/ Policies/ Events/ Jobs/   (only the folders a domain needs)
    app/Http/{Controllers,Requests,Resources,Middleware}/
    app/Livewire/{Public,Account,Admin}/
    database/{migrations,factories,seeders}/
    resources/{views,css,js}/
    routes/{web,admin,api,console}.php
    tests/{Unit,Feature,Security,Browser}/
    docker/  .github/workflows/  docs/{decisions}/

## 9. Implementation plan
| Phase | Scope | Gate |
|---|---|---|
| -1 | These documents | Owner approves; open decisions answered |
| 0 | Laravel, Docker, database, auth with TOTP, RBAC, audit log, CI, design tokens | Boots, auth tests and migrations pass, CI green |
| 1 | Public pages, profiles, agencies, dashboard, state machine | Listing workflow end to end |
| 2 | Media pipeline, verification, moderator UI | Upload and verification security tests |
| 3 | Search, geography, saved searches, alerts | Accuracy and privacy tests |
| 4 | Reviews, reports, cases, restrictions | Moderation workflows |
| 5 | Billing abstraction, payments disabled | Test mode clearly separated |
| 6 | Privacy requests, consent, jurisdictions, admin | Privacy and access tests |
| 7 | REST API, webhooks | API security tests |
| 8 | Load, security, restore drill, accessibility | Release criteria |
| 9 | Production configuration and runbook | Explicit approval to deploy |

One change to the specified order: listings cannot reach "published" in Phase 1 for real users,
because verification arrives in Phase 2. Phase 1 tests publication with fictional seeded verifications.
A minimal jurisdiction gate (default disabled) is built in Phase 1, not Phase 6.

## 10. First files in Phase 0
`composer.json`/lock, `package.json`/lock, `.env.example`, `.gitignore`, `CLAUDE.md`,
`docker/` and `compose.yaml`, identity/RBAC/audit migrations, Fortify configuration, policies,
`tests/Feature/Auth/*`, `tests/Security/*`, `.github/workflows/ci.yml`, `docs/design-system.md`,
`docs/implementation-status.md`, `docs/decisions/`.

## 11. Gate -1 acceptance criteria
- [ ] Assessment, architecture, schema, ERD, threat model, jurisdiction and payment documents reviewed
- [ ] Repository visibility decided
- [ ] Target countries named, or explicit decision to build with every country disabled
- [ ] Permitted service categories confirmed
- [ ] WordPress data: migrate or start empty
- [ ] Brand name and assets supplied, or approval to propose them
- [ ] Approval to start Phase 0

## Migration considerations
Treat any legacy export as untrusted: import data only (no PHP, plugins or themes), into staging
tables, with validation. Do not import passwords; force reset. Do not import photos or listings as
published; each account must pass age verification and each image the pipeline. Confirm a lawful
basis for moving personal data. The original site stays untouched.
