# Backlog

## Decisions for the owner
- Editing an approved or published listing hides it until it is reviewed again. Keeping the old version
  visible while changes wait would need stored revisions.

## Deferred from Phase 1
- search and sorting (3); reviews, report button (4); featured
  listings (5). There is no way to report a listing yet, so do not open to the public before Phase 4.
- No screen to delete or rename places, services or categories, or to delete a listing or agency.
- Agency owners cannot withdraw a pending invitation; it expires after seven days.
- No user_profiles table: nothing needs one yet.

## Before real users
- Escalation and evidence procedure for suspected abuse material (decisions/0003).

## Media follow-ups
- Object storage adapter; video; reordering beyond choosing the main photo.

## Sign-up follow-ups
- Plans are not offered; payments stay disabled.
- Sign-up reveals whether an address is registered (see decisions/0002).

## Identity check follow-ups
- No screen to change country, or to lift an under-age suspension.
- Approvals expire after two years with no reminder.

## Gaps left by Phase 0
- Terms and privacy text has not been written. Once published in the backend, registration records consent.
- Breached-password check not enabled (it calls an external service; owner decision).
- Country name and currency cannot be edited, and countries cannot be deleted.
- Horizon is served without the CSP.
- Pin CI actions by commit SHA and base images by digest before release.
- Redis has no password; it relies on the internal network.

## Later
Account deletion and export (Phase 6), backups and restore drill (8), deployment and monitoring (9).
