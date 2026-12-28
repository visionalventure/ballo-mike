# Development workflow

Test database (matches `phpunit.xml` and CI):

    docker run -d --name exct-test-pg -p 55432:5432 -e POSTGRES_DB=exct_test \
      -e POSTGRES_USER=test -e POSTGRES_PASSWORD=test postgres:17-alpine
    php artisan test

Tests need PHP 8.4 (Pest 5). Inside Docker, run them with host networking so `127.0.0.1:55432` resolves:

    docker build -f docker/php/Dockerfile --target dev -t exct-dev .
    docker run --rm --network host -v "$PWD:/var/www/html" exct-dev php artisan test

Branch, keep commits focused, run the checks in `CLAUDE.md`, stop at each phase gate.

## Uploads
`docker compose up` also starts `clamav` (needs about 1.5 GB of memory; allow a minute to load) and the
`media` worker. Uploads stay "being processed" until both are running.
