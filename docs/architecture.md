# Architecture (proposed)

Modular monolith. One Laravel application, several process types.

    Internet -> edge/CDN (vendor TBD) -> Nginx -> PHP-FPM (web, API, Livewire)
                                                    |-> PostgreSQL (authority)
                                                    |-> Redis (cache, sessions, queues)
                                                    |-> Meilisearch (public projection)
                                                    |-> S3-compatible private storage
    Horizon workers: default, search, mail, webhooks
    Media worker (separate container, resource-limited, no outbound network) <-> ClamAV

Rules:
- Only Nginx is reachable from outside; data services are on a private network.
- Business rules live in domain actions and policies, never in Blade or JavaScript.
- Profile state changes go through one transition action that checks policy, verification and
  jurisdiction, then writes status history and an audit entry in one transaction.
- Publication predicate (one scope used everywhere): status = published AND required verifications
  unexpired AND jurisdiction enabled AND owner not restricted.
- Side effects (indexing, mail, webhooks) are idempotent queued jobs dispatched after commit.
  De-listing is also applied synchronously at read time.
- Admin area uses its own routes, mandatory TOTP and reauthentication for sensitive actions.
- Payments sit behind PaymentProviderInterface; the only shipped adapter is "disabled".
