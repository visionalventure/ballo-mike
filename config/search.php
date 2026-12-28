<?php

return [
    // Off: text search falls back to the database and nothing is indexed.
    'enabled' => (bool) env('SEARCH_ENABLED', true),
    'host' => env('MEILISEARCH_HOST', 'http://meilisearch:7700'),
    'key' => env('MEILISEARCH_KEY'),
    'index' => env('MEILISEARCH_INDEX', 'listings'),
    // Tests wait for Meilisearch to finish each write; the application never needs to.
    'wait' => false,
    // Most matches considered for one text query.
    'max_matches' => 1000,
    'max_saved' => 10,
];
