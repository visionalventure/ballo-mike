# 0001 Foundation choices (2026-12-28)

- Start with no data; no migration (owner).
- Every country disabled; entered from the backend (owner).
- Categories, services, rates and listings are per country (owner).
- Own registration controller, because Fortify's reveals existing accounts and signs in immediately.
- Sessions in PostgreSQL (listable and revocable); cache and queues in Redis.
- Plain Blade for Phase 0 screens; no client-side script, strict CSP.
- "Ballo" is a working name pending a brand decision.
