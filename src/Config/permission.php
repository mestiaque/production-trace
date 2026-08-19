<?php

// Merged into config('permission')['modules']['PRODUCTION_TRACE'] at runtime by
// ProductionTraceServiceProvider::mergePermissions(). Feeds the host's existing
// Roles Setup checkbox UI — permission strings used elsewhere are always
// "<module_key>.<action_key>", e.g. 'trc_part.list', 'trc_line.add'.
//
// Phase 1 only: master data modules. Transactional/scan modules (Production
// Plan, fabric, cutting, bundles, sewing, QC, buyer approval, packing, FG,
// dispatch, scan, reports) are added in later phases per work/prompt2.md §16.

$crud = ['list' => 'List', 'add' => 'Create', 'edit' => 'Edit', 'view' => 'View', 'delete' => 'Delete', 'all' => 'All'];

return [
    'PRODUCTION_TRACE' => [
        'trc_season' => ['label' => 'Seasons', 'permissions' => $crud],
        'trc_product' => ['label' => 'Products', 'permissions' => $crud],
        'trc_size_group' => ['label' => 'Size Groups', 'permissions' => $crud],
        'trc_fabric' => ['label' => 'Fabrics', 'permissions' => $crud],
        'trc_trim' => ['label' => 'Trims', 'permissions' => $crud],
        'trc_part' => ['label' => 'Parts', 'permissions' => $crud],
        'trc_style_part' => ['label' => 'Style ↔ Part Mapping', 'permissions' => $crud],
        'trc_line' => ['label' => 'Lines', 'permissions' => $crud],
        'trc_operator' => ['label' => 'Operators', 'permissions' => $crud],
        'trc_department' => ['label' => 'Departments', 'permissions' => $crud],
        'trc_defect_type' => ['label' => 'Defect Types', 'permissions' => $crud],
        'trc_vendor' => ['label' => 'Vendors', 'permissions' => $crud],
        'trc_warehouse' => ['label' => 'Warehouses', 'permissions' => $crud],
        'trc_location' => ['label' => 'Locations', 'permissions' => $crud],
        'trc_machine' => ['label' => 'Machines', 'permissions' => $crud],
        'trc_workflow_stage' => ['label' => 'Workflow Stages', 'permissions' => $crud],
    ],
];
