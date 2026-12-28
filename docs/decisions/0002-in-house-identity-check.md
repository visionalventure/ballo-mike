# 0002: identity checks done in-house (2026-12-28)

## Decision (owner)
Everyone registers with their country and WhatsApp number, uploads photo ID, and staff approve the
account. Unapproved accounts cannot create or join a listing or an agency.

## Why documents are stored at all
The specification forbids storing raw identity documents without a documented need and a security
design. The need is that staff cannot check what they cannot see. They are kept only until decided.

## Controls
- Images only; each is redrawn (dropping metadata and appended content), encrypted with the
  application key and stored on a private disk.
- Deleted on approval, rejection, or after 30 days undecided. A daily command removes leftovers.
- Only `verifications.review` (verification specialist, super admin) can view them, with two-factor
  authentication; every view and decision is audited. Nobody can check their own.
- Kept after a decision: outcome, reviewer, time, expiry and an age capped at 25, plus the date of
  birth from the ID on the account (encrypted), so a profile can show an age. No document number or image.
- A photo of the person holding the ID is required, so another adult's ID is not enough on its own.
  Staff compare by eye; no facial recognition. `VERIFICATION_REQUIRE_PHOTO_WITH_ID=false` turns it off,
  which was not part of the owner's request.

## Open, for the owner and legal counsel
- Whether any country requires keeping ID copies or dates of birth. If so this design must change.
- Data protection duties (lawful basis, privacy notice, registration with a regulator) per country.
- Malware scanning is not in place; redrawing the image is the current defence.
- Changing `APP_KEY` makes pending images unreadable. Backups must not retain the private volume longer
  than the retention above.

## Update, sign-up flow (2026-12-28, owner approved)
- New accounts are signed in at once. This lets someone find out whether an address is already
  registered, which the earlier email-first flow did not. Sign-up is rate limited.
- Drafts may exist before approval; review and publication require it, whatever the country's rules.
- Agencies may prepare a profile. It becomes a draft only when the person, checked, accepts it, and only
  they can publish it or set its contacts.
- Gender options are per country; "Gay" and "Transsexual" start off.
- Password minimum is 8 characters.
