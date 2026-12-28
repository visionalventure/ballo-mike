<?php

return [
    // Private disk. Nothing on it is reachable except through the application.
    'disk' => env('MEDIA_DISK', 'local'),
    'max_kilobytes' => 8192,
    'max_dimension' => 6000,
    'min_dimension' => 300,
    'max_per_listing' => 10,
    // Longest side, in pixels, of each copy that is served.
    'variants' => ['large' => 1600, 'card' => 600, 'thumb' => 200],
    // Perceptual hashes this close are flagged to the moderator as possible copies.
    'duplicate_distance' => 5,
    'clamav' => ['host' => env('CLAMAV_HOST', 'clamav'), 'port' => (int) env('CLAMAV_PORT', 3310)],
];
