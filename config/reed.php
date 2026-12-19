<?php

/*
|--------------------------------------------------------------------------
| REED application settings
|--------------------------------------------------------------------------
| settings.defaults lists every key the admin "Site settings" and "Homepage"
| screens may store in the site_settings table. Unknown keys are ignored.
*/

return [

    'uploads' => [
        // Server-side limits in kilobytes. Client-side checks mirror these but are never trusted.
        'cover_max_kb' => 4096,
        'banner_max_kb' => 6144,
        'page_max_kb' => 8192,
        'avatar_max_kb' => 2048,
        'brand_max_kb' => 1024,
        'pages_per_upload' => 60,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'mimetypes' => ['image/jpeg', 'image/png', 'image/webp'],
        'max_dimension' => 12000, // px, guards against decompression-bomb sized images
    ],

    'catalog' => [
        'per_page' => 12,
        'api_max_per_page' => 48,
    ],

    'settings' => [
        'defaults' => [
            'site_name' => 'REED.',
            'site_tagline' => 'Find your next manga, and read the chapters published on REED.',
            'site_description' => 'REED is a manga and webtoon discovery site. Browse the catalog by genre and status, keep a list of series you follow, and read chapters that have been published on REED.',
            'contact_email' => '',
            'contact_instagram' => '',
            'footer_note' => '',
            'logo' => '',
            'favicon' => '',
            'community_require_approval' => '0',
            'promo_active' => '1',
            'promo_title' => 'REED Premium is on the way',
            'promo_text' => 'Ad-free reading and a sharper reader are planned. Subscriptions are not open yet.',
            'promo_cta_label' => 'See the plans',
            'promo_cta_url' => '/premium',
            'home_show_picks' => '1',
            'home_show_recent' => '1',
            'home_show_genres' => '1',
            'home_genre_spotlight' => '',
        ],
    ],
];
