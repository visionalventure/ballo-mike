# Payment and vendor eligibility

Checked 2026-12-28 from the published policy pages. Silence is not approval; get written acceptance.

| Vendor | What the policy says | Status |
|---|---|---|
| Stripe (updated 2026-09-22) | Prohibits "Adult services, including prostitution, escorts..." | **Not usable** |
| MTN MoMo | No explicit category found in search; full merchant terms not read; API terms bar promoting illegal activity | Unconfirmed |
| Hetzner | Section 8.2 bars "pornographic or obscene material" | Ask before choosing |
| Vercel | Bars "offensive, obscene" content and illegal services | Ask; also a poor fit for Laravel |
| Render, Supabase, Railway, Cloudflare, Backblaze | No adult or escort clause found; general illegal-use bans and discretionary termination | Ask in writing |
| Email, SMS, verification, error monitoring | Not checked | Required before Phase 2 / 9 |

Updated Cloudflare terms take effect 2027-01-15 and were not read; Hetzner per-product policies were
not read.

Hosting and email were re-checked on 2026-12-29: see deployment-plan.md. Postmark and Resend prohibit
escort services.

## Rules
Billing ships disabled. No real transaction without legal approval and written provider acceptance
that names the business accurately. No workaround, disguised descriptor or mislabelled category.
A connected MoMo **sandbox** credential is not merchant approval.

## Sources
https://stripe.com/legal/restricted-businesses
https://www.hetzner.com/legal/terms-and-conditions
https://vercel.com/legal/acceptable-use-policy
https://render.com/acceptable-use
https://supabase.com/aup
https://railway.com/legal/fair-use
https://www.cloudflare.com/terms/
https://www.backblaze.com/company/policy/acceptable-use-policy
