<?php

return [
    // Bump when the terms or privacy policy change; members accept the new version on next login.
    'terms_version' => env('MATRIMONY_TERMS_VERSION', '2026-11-18'),

    // Login by SMS code. Off until an SMS gateway is live: members then register and log in with phone + password.
    // Turn on (MATRIMONY_OTP_LOGIN=true) only where codes are really delivered, or locally with OTP_FIXED_CODE.
    'otp_login' => (bool) env('MATRIMONY_OTP_LOGIN', false),

    'max_photos' => 6,

    // Days an unanswered contact request stays open.
    'contact_request_days' => 14,
];
