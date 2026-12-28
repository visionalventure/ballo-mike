# Listing tiers: stage 1 built (2026-12-28), stage 2 blocked

A tier changes where a listing appears. It never changes what is checked, moderated or visible.

## Stage 1: staff-assigned, no money
- Tiers are defined per country (name, order, optional limit on active places, on or off). None exist
  and none are on until an administrator adds them. Suggested: Premium, VIP, VVIP.
- An assignment has a listing, a tier, a start, an end (30 days by default), who gave it and why.
  One active tier per listing. It ends by itself and can be cancelled early.
- New permission `tiers.manage`, not given to moderators. Every change is audited.
- Home page: a section per tier above "Newly added". Browse: tier first, then newest, rotating daily
  within a tier so the same people are not always on top. Price sort and text relevance ignore tiers.
- Cards carry the tier name, styled so it cannot be mistaken for a verification badge, with a note
  that featured listings are placed higher.
- Owners see their tier and end date. There is nothing to buy.

Data: `listing_tiers` and `tier_assignments`, with composite keys so a tier only applies in its country.

Tests (the gate): tiers never make a hidden listing visible; no tier crosses countries; expiry and
limits hold under concurrent assignment; only permitted staff can assign, never to their own listing.

## Stage 2: paid (blocked)
Needs, in writing: legal approval per country, a payment provider that accepts this category of
business, refund terms, and a tax position. Then: prices per country in minor units, orders and
payments with pending, paid, failed, refunded and disputed states, and confirmation only from the
provider's signed callback. Paid placements are labelled as paid.

Until then, no money is taken for a tier, inside the site or outside it.

## Not part of this
"Unlock" paywalls, "Online now" and "Near me".
