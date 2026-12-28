# 0003: listing photos (2026-12-28)

Upload → encrypted quarantine → ClamAV → redraw (drops metadata) → WebP copies → hashes →
a moderator → visible. No scanner verdict means the file stays in quarantine; nothing is released.

- Processing runs on its own `media` queue worker with memory limits and, in production, no outbound route.
- Pictures are served only by the application, which rechecks approval and listing visibility each time.
  Public copies may be cached for five minutes, so a takedown takes at most that long.
- The original upload is deleted once processed. Rejected and removed files are deleted; the row and
  hashes stay, so a returning picture is recognised.
- A photo added by an agency is not shown until the listed person allows it.
- "Serious concern" hides the photo from everyone, keeps the files and suspends the account.
- No facial recognition. There is no automated content classifier: every photo is judged by a person.

## Open
- A written escalation and evidence procedure for suspected child abuse or trafficking material, with
  legal advice on reporting duties and lawful retention, **before real users**. There is no screen to
  view or release held files; that is deliberate until the procedure exists.
- Object storage (S3) needs the Flysystem adapter package and a test run; photos are on a local volume.
- Duplicate search compares against every photo; revisit at scale.
