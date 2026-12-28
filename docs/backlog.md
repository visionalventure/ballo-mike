# Backlog

## Phase 1
Regions, counties and cities per country; services and rates per category (country currency); profiles
and agencies; publication state machine; public pages; user_profiles; Livewire and Alpine.

## Gaps left by Phase 0
- No way to assign moderator, verification or finance roles (only console super admin). Needs a user screen.
- Name and email cannot be changed yet.
- Terms and privacy pages do not exist, so registration records no consent. Required before real users.
- Breached-password check not enabled (it calls an external service; owner decision).
- Country name and currency cannot be edited, and countries cannot be deleted.
- Horizon is served without the CSP.
- Pin CI actions by commit SHA and base images by digest before release.
- Redis has no password; it relies on the internal network.

## Later
Account deletion and export (Phase 6), backups and restore drill (8), deployment and monitoring (9).
