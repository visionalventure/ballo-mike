# Procedure for suspected child abuse, trafficking and non-consensual images

**Draft, 29 December 2026. Not legal advice. Not in force until a lawyer has confirmed it for each
country we open and every blank is filled in.**

## Who
| Role | Name | Reach by | Deputy |
|---|---|---|---|
| Safety lead (owns this, decides reports to authorities) | The site owner | Kept outside this repository | ______ |
| Technical operator (server access, preserves files) | ______ | ______ | ______ |
| Lawyer | ______ | ______ | ______ |

Someone who can act must be reachable every day, including weekends and holidays.

This repository is public: write phone numbers, personal names and incident details only in a private copy.
Urgent report emails go to accounts that may moderate, so the safety lead needs such an account.

## Five rules
1. **A person in immediate danger: call the emergency number now.** Everything else comes after.
2. If in doubt whether someone is an adult or is willing, treat it as if they are not.
3. **Never download, screenshot, print, forward or attach a suspected image of a child.** Not to a
   colleague, not to the lawyer, not as proof. Refer to it by listing and report time. Look no more
   than you must.
4. Do not contact, warn or question the account holder. Do not investigate or confront anyone.
5. Do not delete anything, and do not promise a reporter any outcome.

## What the site does by itself
A report of "under 18", "forced" or "my photos without consent" hides the listing and emails moderators.
While hidden, its owner cannot edit it or remove its photos. A listing cleared in the previous 30 days
is **not** hidden again automatically: act on the email.

## Times
| Report | First look | Decision |
|---|---|---|
| Possible child, or someone forced | within 1 hour | same day |
| Photos or identity used without consent | within 4 hours | within 24 hours |
| Scam, fake or other | within 1 day | within 3 days |

These are targets to agree, and the site does not remind or escalate when one is missed.

## A. Possible child, or someone forced or exploited
1. Moderator opens Admin → Reports. If the concern came by phone or email, first file it with “Report this
   listing” on the public page, choosing a serious reason.
2. Press **Close account and keep evidence**. Do this before anything else; it can be undone by the
   operator if it proves wrong, lost evidence cannot. Do not press "Take listing down" or reject photos:
   rejecting a photo deletes its files.
3. Tell the safety lead at once, by phone. No images.
4. The safety lead reports to the police, and for images of a child also to the national hotline
   (table below), **the same day**. Do not wait for certainty.
5. The operator preserves the evidence (below).
6. Record it in the incident log.
7. Check for the same person elsewhere: other listings on the account or agency, and photos flagged as
   copies. Report those too.

## B. Photos or identity used without consent
1. Leave the listing hidden. Compare with what the reporter says; ask them for no intimate images.
2. If it is plausible, press **Close account and keep evidence**. If it is clearly a mistake, press
   **Nothing wrong**.
3. Tell the reporter, if they left an email, that it has been acted on and how to go to the police.
4. Any sign of coercion or age under 18: follow A.

## C. Scam, fake or other
Check the listing; take it down with a reason, or mark nothing wrong. Anything worse: follow A.

## Evidence (operator)
- Held photos are on the private storage volume under `media/{photo id}/`. The application has no screen
  to view them, on purpose. They are not encrypted, so limit server access to named people.
- Keep the files, the database rows for the listing, account, reports and audit log, and the server logs
  for the period. Back up to encrypted storage with access limited to the safety lead and operator.
- Hand over only on the authorities' instruction, in the way they specify. Never by ordinary email.
- Delete only when the lawyer or the authorities say so, and log it.
- **Identity document images are deleted once a check is decided**, so they will not be available. The
  check's outcome and the date of birth recorded from it remain.

## Where to report (confirm and fill in per country)
| Country | Emergency number | Police unit | Child abuse hotline | Anti-trafficking line | Legal duty and deadline | Keep evidence for |
|---|---|---|---|---|---|---|
| ______ | ______ | ______ | ______ | ______ | ______ | ______ |

To find a hotline: INHOPE (inhope.org) lists national hotlines. NCMEC's CyberTipline (report.cybertip.org)
and the Internet Watch Foundation (iwf.org.uk) also take reports; which applies to us is for the lawyer.

## Incident log
One entry per incident, kept outside the site, without images: date and time received; listing and
account ids; what was reported; who did what and when; who was told outside the company and their
reference number; where evidence is; when it may be deleted.

## People
- Moderators are told about this work before they take it on, may step away from any case, and have
  access to support: ______.
- Everyone with a role reads this before starting and again every six months. Run one practice with
  made-up data before launch.

## For the lawyer
1. In each country: must we report, to whom, how fast, and does that cover attempts and suspicions?
2. How long must or may we keep evidence, and may we hold such images at all?
3. Do data protection duties (notifying the account holder, access requests) pause during an incident?
4. Must we keep identity document images, which we currently delete?
5. Who is personally liable?

## Gaps in the software
- No reminder or escalation if a report is not looked at.
- No screen to release held files or restore an account closed by mistake; the operator does it.
- Reports cover listings only, not agencies.
- Automatic backups are not set up.
