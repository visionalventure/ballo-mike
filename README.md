# Ballo (working name)

A moderated, country-by-country directory for adults. Laravel 13, PHP 8.4, PostgreSQL 17, Redis.
**Status:** Phase 1 complete; identity checks (part of Phase 2) built. Listing photos and search built. Not deployed.

## Run locally
    cp .env.example .env
    docker compose run --rm --no-deps app composer install
    docker compose run --rm --no-deps app php artisan key:generate
    npm ci && npm run build
    docker compose up -d
    docker compose exec app php artisan migrate --seed
    docker compose exec app php artisan app:make-super-admin you@example.com

Site: http://localhost:8000. Mail: http://localhost:8025.

## Entering a country
Sign in as super administrator, turn on two-factor authentication, then **Admin → Countries**. A new
country is disabled. It can be opened only with approved legal status, an approval reference, review
dates and a policy version. It closes by itself when the next review date passes. Add that country's
categories on the same page.

Documentation is in `docs/`.

Staff roles: `php artisan app:assign-role person@example.com moderator`.
