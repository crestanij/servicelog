<?php

return [
    'slug' => 'servicelog',
    'name' => env('APP_NAME', 'ServiceLog'),
    'tagline' => 'NZ Vehicle Logbook',
    'accent' => 'emerald',
    'icon' => 'Gauge',

    'auth' => [
        'mode' => env('AUTH_MODE', 'invite_only'),
        'cloudflare_exempt' => ['up'],
    ],

    'workers' => [
        'queue' => true,
        'scheduler' => false,
    ],

    'navigation' => [
        'sidebar' => [
            ['label' => 'Dashboard', 'href' => '/', 'icon' => 'Gauge'],
            ['label' => 'Garage', 'href' => '/vehicles', 'icon' => 'Car'],
            ['label' => 'Scan Invoice', 'href' => '/ingestions', 'icon' => 'Camera'],
            ['label' => 'Workshops', 'href' => '/workshops', 'icon' => 'Wrench'],
        ],
        'mobile' => [
            ['label' => 'Dashboard', 'href' => '/', 'icon' => 'Gauge'],
            ['label' => 'Garage', 'href' => '/vehicles', 'icon' => 'Car'],
            ['label' => 'Scan Invoice', 'href' => '/ingestions', 'icon' => 'Camera'],
            ['label' => 'Workshops', 'href' => '/workshops', 'icon' => 'Wrench'],
        ],
    ],

    'admin_tabs' => [
        ['title' => 'Integrations', 'href' => '/admin/integrations', 'icon' => 'Plug'],
    ],

    'user_owned_relations' => [],

    'exporters' => [],
];
