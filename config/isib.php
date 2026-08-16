<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Identity
    |--------------------------------------------------------------------------
    |
    | Display name, short code, and release channel of the admin panel. These
    | values are rendered in the browser title, the sidebar brand, and the
    | panel footer so the build is always identifiable at a glance.
    |
    */

    'name' => env('ISIB_NAME', 'آی‌سیب'),

    'name_latin' => env('ISIB_NAME_LATIN', 'iSib'),

    'code' => env('ISIB_CODE', 'ISIB-ADMIN'),

    'version' => env('ISIB_VERSION', '0.1.0-beta'),

    'is_beta' => (bool) env('ISIB_BETA', true),

    /*
    |--------------------------------------------------------------------------
    | Author
    |--------------------------------------------------------------------------
    |
    | Credit shown in the panel footer so the hiring-task build is attributed.
    |
    */

    'author' => [
        'name' => env('ISIB_AUTHOR_NAME', 'اردوان شام روشن'),
        'email' => env('ISIB_AUTHOR_EMAIL', 'shamroshanardavan@gmail.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Right To Left Locales
    |--------------------------------------------------------------------------
    |
    | Locales rendered with `dir="rtl"`. Layouts read this list to decide the
    | document direction instead of hardcoding Persian.
    |
    */

    'rtl_locales' => ['fa', 'ar', 'he', 'ur'],

    /*
    |--------------------------------------------------------------------------
    | Panel Clock Timezone
    |--------------------------------------------------------------------------
    |
    | Timezone used to render the Jalali date and time in the panel. Falls back
    | to the application timezone when left empty.
    |
    */

    'timezone' => env('ISIB_TIMEZONE', 'Asia/Tehran'),

    /*
    |--------------------------------------------------------------------------
    | Developer Links
    |--------------------------------------------------------------------------
    |
    | Reference material surfaced in the sidebar footer. External entries open
    | in a new tab, so keep them absolute when they leave the panel.
    |
    */

    'links' => [
        'api_docs' => env('ISIB_API_DOCS_URL', '/docs/api'),
        'guide' => env('ISIB_GUIDE_URL', '/docs'),
        'github' => env('ISIB_GITHUB_URL', 'https://github.com/ardavanshamroshan/isib-store'),
        'sib_irani' => env('ISIB_SIB_IRANI_URL', 'https://sibirani.com/'),
    ],

];
