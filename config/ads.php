<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AdSense & Configurable Ad Slots
    |--------------------------------------------------------------------------
    | Toggle ads globally or configure Google AdSense client and slot IDs.
    | When enabled without an AdSense client ID, clean, non-intrusive
    | sponsorship/privacy promo placeholders can be shown or hidden.
    */
    'enabled' => (bool) env('ADS_ENABLED', true),
    'show_placeholders' => (bool) env('ADS_SHOW_PLACEHOLDERS', true),
    'adsense_client' => env('ADSENSE_CLIENT_ID', ''),
    'slots' => [
        'top_banner' => [
            'enabled' => (bool) env('ADS_TOP_BANNER_ENABLED', true),
            'slot_id' => env('ADSENSE_TOP_BANNER_SLOT', ''),
            'format' => 'horizontal',
        ],
        'post_download' => [
            'enabled' => (bool) env('ADS_POST_DOWNLOAD_ENABLED', true),
            'slot_id' => env('ADSENSE_POST_DOWNLOAD_SLOT', ''),
            'format' => 'rectangle',
        ],
    ],
];
