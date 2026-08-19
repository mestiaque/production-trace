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

    // work/prompt2.md §6 Module 02 — a roll's 4-point score (points per 100
    // sq yd) at or below this is suggested as Pass; the inspector can still
    // override to Hold/Reject regardless.
    'fabric_qc_pass_threshold' => env('PRODUCTION_TRACE_FABRIC_QC_THRESHOLD', 20),
];
