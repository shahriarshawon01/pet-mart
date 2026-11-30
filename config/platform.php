<?php

/*
| Multi-site platform settings. Each site (vertical) is a row in the `sites` table and a module
| under app/Modules. Code that runs without a site context (pet API, console, queue) uses default_site.
*/
return [
    'default_site' => env('PLATFORM_DEFAULT_SITE', 'pet'),

    // Admin panel API: the site an admin is working on is sent in this header (default_site if absent).
    'admin_site_header' => 'X-Site',

    // Lifetime of signed links to private files (NID scans, payment screenshots), in minutes.
    // Local development only: a fixed 6-digit login code (see OtpService::fixedCode). Never set it on a server.
    'otp_fixed_code' => env('OTP_FIXED_CODE'),

    'private_media_ttl' => (int) env('PRIVATE_MEDIA_TTL', 10),
];
