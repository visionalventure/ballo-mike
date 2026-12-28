# Project conventions

Moderated directory of adult listings, organised by country. Read `docs/implementation-status.md` first.
Work in phases and stop at each gate (`docs/initial-assessment.md`).

## Rules that must not be broken
- Countries, categories, services, rates and listings are per country. Never add a global list.
- Every country starts disabled. Nothing public may bypass `Country::available()`.
- Never seed countries, accounts or real personal data.
- Email verification and the age checkbox are not identity or age verification. Never badge them as such.
- Payments stay disabled until legal and provider approval are documented.
- No facial recognition or biometric inference.

## Code
- Domain code in `app/Domain/<Area>`; controllers stay thin; validate in Form Requests.
- Authorise server-side, deny by default. Audit every sensitive action with `RecordAudit` (no secrets in context).
- CSP forbids inline scripts and styles.
- UI uses the tokens and classes in `resources/css/app.css`.

## Before committing
    vendor/bin/pint --test
    vendor/bin/phpstan analyse --memory-limit=1G
    php artisan test        # PostgreSQL on 127.0.0.1:55432, and Meilisearch on 7700, see docs/development-workflow.md
