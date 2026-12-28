<?php

return [
    'lifetime_days' => (int) env('LISTING_LIFETIME_DAYS', 90),
    'max_per_owner' => (int) env('LISTINGS_PER_OWNER', 3),
];
