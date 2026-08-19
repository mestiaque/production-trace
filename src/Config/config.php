<?php

return [
    'name' => 'Production Trace',

    'route' => [
        'prefix'     => 'admin/production-trace',
        'as'         => 'tracing.',
        'middleware' => ['web', 'auth'],
    ],

    'company' => [
        'name' => env('COMPANY_NAME', 'Suhana Fashions Limited'),
    ],
];
