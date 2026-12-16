<?php

return [
    // Bump when the terms or privacy policy change; members accept the new version on next login.
    'terms_version' => env('MATRIMONY_TERMS_VERSION', '2026-11-18'),

    'max_photos' => 6,

    // Days an unanswered contact request stays open.
    'contact_request_days' => 14,
];
