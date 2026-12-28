# Threat model (initial)

Assets: identity and verification results, contact and location data, private media, moderation notes,
reports, admin accounts, payment records.

Actors: anonymous scrapers, malicious registrants, traffickers or coercers, impersonators, stalkers,
abusive ex-partners, rogue agency managers, rogue staff, external attackers.

| Threat | Control | Test |
|---|---|---|
| Minor or coerced person listed | Age and identity verification before publication, human review, report route with priority escalation | Publication refused without valid checks |
| Agency controls a person's listing without consent | Each listed person verifies and consents themselves, and can remove the listing | Agency cannot publish without that consent |
| Stolen or non-consensual photos | Verified-subject review, hash matching, takedown with no account needed | Takedown hides media at once |
| Stalking or deanonymisation | No precise addresses, EXIF stripped, opt-in contact reveal, rate limits | No private fields in HTML, API or index |
| IDOR / cross-agency access | Policies and scoped queries | Cross-user and cross-agency tests |
| Staff misuse | Granular permissions, no default access to identity data, append-only audit | Role boundary tests |
| Account takeover | Argon2id, throttling, TOTP, session revocation | Rate-limit and session tests |
| Malicious upload | Quarantine, content sniffing, ClamAV, pixel limits, re-encode, isolated worker | Polyglot, bomb and EICAR tests |
| XSS, CSRF, SQLi, mass assignment | Framework escaping, CSP, CSRF tokens, bound queries, guarded models | Feature tests |
| SSRF via webhooks | Block private ranges, resolve then pin | SSRF tests |
| Forged or replayed webhooks | HMAC, timestamp window, unique event id | Forgery and replay tests |
| Cache poisoning or leaked private pages | No shared caching of authenticated responses, trusted proxy list | Header tests |
| Backup theft | Encrypted off-site backups, separate key | Restore drill |

To be extended against OWASP ASVS at each gate.
