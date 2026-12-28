# 0004: search (2026-12-28)

Meilisearch only matches words. PostgreSQL applies every filter and the public-visibility rule to its
matches, so a stale index entry is never shown, and filters are written once.

- Indexed: name, description, place, country, service and category names. No contacts, ages, owners,
  verification or moderation data. Price and date are database filters.
- Listing changes are synced by queued jobs; changes affecting many listings, and a ten-minute timer,
  rebuild the index. `php artisan search:sync` restores it from scratch.
- If Meilisearch is down, search matches exact words from the database and says so.
- Place, category, gender and price filters need a country, because each is defined per country.
- No verification filter: every public listing has already passed its country's required checks.
- No map or distance search: listings hold no coordinates, by design. Discovery is by region and city.
- Search words are not stored, and the web server logs paths without query strings.
- Alert emails are daily, say only how many results are new, and can be stopped from the email.

## Limits and open items
- At most 1,000 matches are considered for one text query.
- Typos are forgiven in words of five letters or more (Meilisearch default).
- Before production, give the application a restricted Meilisearch key instead of the master key.
