<?php

return [
    'provider' => 'nominatim',
    'nominatim' => [
        'search_url' => 'https://nominatim.openstreetmap.org/search',
        'reverse_url' => 'https://nominatim.openstreetmap.org/reverse',
        'user_agent' => env('GEO_USER_AGENT', env('APP_NAME', 'MyStore') . ' Geocoding Client'),
    ],
];
