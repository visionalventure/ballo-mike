<?php

return [
    // ID images are encrypted on this disk and deleted as soon as a decision is made.
    'disk' => env('VERIFICATION_DISK', 'local'),
    'max_kilobytes' => 4096,
    // A second photo of the person holding the ID, compared by a member of staff. Never by software.
    'require_photo_with_id' => env('VERIFICATION_REQUIRE_PHOTO_WITH_ID', true),
    // Undecided requests are withdrawn and their images deleted after this long.
    'pending_days' => 30,
    // How long an approval lasts, or until the document expires if that is sooner.
    'valid_days' => 730,
];
