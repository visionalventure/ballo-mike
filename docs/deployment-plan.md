# Deployment plan

**29 December 2026. A plan only: nothing is deployed, no account opened, nothing bought.**
Production containers have never been run. Not legal advice.

## Recommendation
One server from a host that accepts adult advertising **in writing**, running `compose.prod.yaml`, with a
TLS proxy in front, encrypted off-site backups, and an email service that accepts this business. Deploy
first as a private staging site with made-up data. Keep every country disabled until its legal review.

## Gate 0: decide before spending money
| Decision | Why it blocks |
|---|---|
| Which country or countries first | Decides legality, law-enforcement duties and where data may live. See jurisdiction-compliance.md: our unverified notes flag several as unlawful or restricted |
| A lawyer's written view for that country | Nothing opens without it |
| Company, domain name, contact address | Providers ask for them |
| Deputy and technical operator named | Serious reports need someone awake |

## Hosting (policy pages read 2026-12-29)
| Provider | What its terms say | Verdict |
|---|---|---|
| Hetzner | s.8.2 bars "pornographic or obscene material" | Do not use |
| MojoHost | Says it is made for adult businesses (from a competitor's comparison page, not checked) | **Ask first** |
| Railway, Render, Cloudflare | No adult or escort clause; illegal use banned; can suspend at discretion | Only with written acceptance |
| HostSlim | Acceptable use policy bars "obscene" material | Ask; weaker |
| Vercel | Bars obscene content; poor fit for this application | No |
| Worldstream | Policy not readable | Unknown |

No page read says escort advertising is allowed. Silence is not permission.

## Email
| Service | Verdict |
|---|---|
| Postmark, Resend | List "Escort services" as prohibited. **Do not use** |
| Amazon SES, Mailgun | No escort clause in the pages read; Mailgun bars "offensive and/or obscene" activity. Ask in writing |

Without email nobody can confirm an account, reset a password or receive an urgent report.

## Message to send each provider
> We plan to run a moderated directory of adult (18+) escort and companionship advertisements, limited to
> countries where our lawyer confirms this is lawful. Every advertiser passes a manual ID check and every
> listing and photo is reviewed by a person. Do your terms allow us to use your service for this? Please
> confirm in writing, and tell us any conditions.

Describe the business as it is. A provider that finds out later can cut the service without notice.

## Server
About 4 vCPU, 8 GB RAM and 100 GB of disk (ClamAV alone may use 3 GB). This is an estimate, not load
tested. Encrypted disk, a region the lawyer accepts, SSH keys only, firewall open on 80 and 443 (and SSH
from known addresses), automatic security updates.

Not included: card payments (still disabled), an SMS provider, or a content delivery network.

## Work still to do in the repository
1. Run the production images end to end and fix what breaks.
2. A TLS proxy service with automatic certificates, and `TRUSTED_PROXIES` set for it. If this is wrong,
   every visitor appears to share one address and the report and sign-in limits apply to all of them.
3. `.env.production.example` (no secrets).
4. A release script: build a versioned image, back up, migrate, seed roles, restart, check `/up`.
5. Nightly encrypted off-site backup of the database and the `private` volume, with a tested restore.
6. A limited Meilisearch key for the application instead of the master key.
7. Alerts for: site down, queue stuck, ClamAV unavailable, disk nearly full, backup failed, mail failing.

## Secrets
Generate on the server; never commit them. **Keep a copy of `APP_KEY` somewhere separate from the
server and the backups**: without it the encrypted data (documents, contacts) cannot be read.

## Order
1. Gate 0 and written provider replies.
2. Repository work above, tested locally.
3. Staging on the chosen host: password protected, not indexed, made-up data only. Test sign-up, ID
   check, photo upload, a serious report, the email it sends, and a restore from backup.
4. Independent security review of the staging site.
5. Production, all countries disabled: create the super administrator, turn on two-factor, fill in Team
   and safety, set mail records (SPF, DKIM, DMARC).
6. Open one country when its review is recorded and its emergency details are filled in.

Each of steps 3, 5 and 6 needs the owner's approval.

## Rollback
Redeploy the previous image version. If a migration changed data, restore the backup taken just before
it; anything entered since is lost.

## Sources
https://www.hetzner.com/legal/terms-and-conditions
https://railway.com/legal/fair-use
https://render.com/acceptable-use
https://www.cloudflare.com/terms/ (a new version applies from 2027-01-15, not read)
https://oxypages.com/blog/adult-friendly-web-hosting (a competitor's comparison)
https://www.hostslim.eu/aup
https://postmarkapp.com/terms-of-service
https://resend.com/legal/acceptable-use
https://aws.amazon.com/aup/
https://www.mailgun.com/legal/aup/
