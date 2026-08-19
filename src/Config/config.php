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

    // work/prompt2.md §6 Module 03 — cutting cannot be entered before fabric
    // is issued against the plan line, unless disabled; cut_qty beyond
    // required_qty x (1 + tolerance%) needs the trc_cutting.approve permission.
    'cutting_requires_fabric_issue' => env('PRODUCTION_TRACE_CUTTING_REQUIRES_ISSUE', true),
    'cutting_extra_tolerance_percent' => env('PRODUCTION_TRACE_CUTTING_TOLERANCE', 3),

    // Default bundle size (settings.default_bundle_qty in the prompt),
    // overridable per cutting at bundle-generation time.
    'default_bundle_qty' => env('PRODUCTION_TRACE_DEFAULT_BUNDLE_QTY', 10),
];
