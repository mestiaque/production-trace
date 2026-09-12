<?php

// Merged into config('permission')['modules']['PRODUCTION_TRACE'] at runtime by
// ProductionTraceServiceProvider::mergePermissions(). Feeds the host's existing
// Roles Setup checkbox UI — permission strings used elsewhere are always
// "<module_key>.<action_key>", e.g. 'trc_part.list', 'trc_line.add'.
//
// Phase 2 added Production Plan (trc_production_plan, trc_production_plan_import).
// Phase 3 added the barcode/scan engine (trc_barcode). Phase 4 added Fabric
// Receive/QC/Issue. Phase 5 adds Cutting & Bundling (trc_cutting). Remaining
// transactional modules (bundle QC, sewing, QC, buyer approval, packing, FG,
// dispatch, reports) are added in later phases per work/prompt2.md §16.

$crud = ['list' => 'List', 'add' => 'Create', 'edit' => 'Edit', 'view' => 'View', 'delete' => 'Delete', 'all' => 'All'];

return [
    'PRODUCTION_TRACE' => [
        'trc_barcode' => ['label' => 'Scan / Barcode', 'permissions' => ['view' => 'View (Scan)', 'reprint' => 'Reprint']],
        'trc_cutting' => [
            'label' => 'Cutting & Bundling',
            // 'approve' gates entering cut_qty beyond the over-cut tolerance
            // — see CuttingService.
            'permissions' => $crud + ['approve' => 'Approve Over-Cut'],
        ],
        'trc_bundle_qc' => ['label' => 'Bundle QC', 'permissions' => ['list' => 'List', 'add' => 'Create', 'view' => 'View', 'all' => 'All']],
        'trc_replacement_cutting' => ['label' => 'Replacement Cutting', 'permissions' => ['list' => 'List', 'edit' => 'Record Cut', 'all' => 'All']],
        'trc_part_process' => [
            'label' => 'Embroidery & Print Jobs',
            'permissions' => ['list' => 'List', 'add' => 'Create/Issue', 'view' => 'View', 'receive' => 'Receive', 'qc' => 'QC', 'edit' => 'Close Job', 'all' => 'All'],
        ],
        'trc_sewing_input' => ['label' => 'Sewing Input Scan', 'permissions' => ['add' => 'Scan', 'all' => 'All']],
        'trc_sewing_output' => ['label' => 'Sewing Output Scan', 'permissions' => ['add' => 'Scan', 'all' => 'All']],
        'trc_sewing_board' => ['label' => 'Sewing Target Board', 'permissions' => ['view' => 'View', 'edit' => 'Set Target', 'all' => 'All']],
        'trc_sewing_qc' => ['label' => 'Sewing QC (Inline/Endline)', 'permissions' => ['add' => 'Inspect', 'view' => 'View Reports', 'all' => 'All']],
        'trc_garment_process' => [
            'label' => 'Washing & Garment Print Jobs',
            'permissions' => ['list' => 'List', 'add' => 'Create/Issue', 'view' => 'View', 'receive' => 'Receive', 'qc' => 'QC', 'edit' => 'Close Job', 'all' => 'All'],
        ],
        'trc_finishing' => [
            'label' => 'Finishing',
            // 'clear_metal' gates clearing a metal-detection block — a
            // deliberately separate, higher-trust permission per
            // work/prompt2.md §6 Module 09's "authorised user" requirement.
            'permissions' => ['add' => 'Scan/Checklist', 'clear_metal' => 'Clear Metal Block', 'all' => 'All'],
        ],
        'trc_internal_final_qc' => ['label' => 'Internal Final QC (AQL)', 'permissions' => ['list' => 'List', 'add' => 'Create', 'view' => 'View', 'all' => 'All']],
        'trc_buyer_inspection' => ['label' => 'Buyer Final QC / Inspection', 'permissions' => ['list' => 'List', 'add' => 'Create', 'view' => 'View', 'all' => 'All']],
        'trc_buyer_approval' => ['label' => 'Buyer Approval / Release', 'permissions' => ['add' => 'Approve/Release', 'all' => 'All']],
        'trc_packing_list' => ['label' => 'Packing Lists', 'permissions' => ['list' => 'List', 'add' => 'Create', 'view' => 'View', 'all' => 'All']],
        'trc_carton' => [
            'label' => 'Carton Packing',
            // 'approve' gates reopening a closed carton — see CartonService::reopenCarton().
            'permissions' => ['list' => 'List', 'add' => 'Scan/Close', 'view' => 'View', 'approve' => 'Reopen Carton', 'all' => 'All'],
        ],
        'trc_fg_receipt' => ['label' => 'FG Receipt', 'permissions' => ['list' => 'List', 'add' => 'Scan', 'view' => 'View', 'all' => 'All']],
        'trc_fg_stock' => ['label' => 'FG Stock Report', 'permissions' => ['view' => 'View', 'all' => 'All']],
        'trc_reports' => [
            'label' => 'Reports & Dashboards',
            'permissions' => ['view' => 'View', 'set_target' => 'Set Daily Target', 'manage_quality_action' => 'Manage Quality Action', 'all' => 'All'],
        ],
        'trc_shipment' => [
            'label' => 'Shipment / Dispatch',
            // 'approve' gates manual short-close — see ShipmentService::shortClose().
            'permissions' => ['list' => 'List', 'add' => 'Create/Dispatch', 'view' => 'View', 'approve' => 'Short-Close Order', 'all' => 'All'],
        ],
        'trc_fabric_receipt' => ['label' => 'Fabric Receipt & Rolls', 'permissions' => $crud],
        'trc_fabric_inspection' => ['label' => 'Fabric QC (4-Point)', 'permissions' => ['list' => 'List', 'add' => 'Create', 'view' => 'View', 'all' => 'All']],
        'trc_fabric_issue' => ['label' => 'Fabric Issue to Cutting', 'permissions' => ['list' => 'List', 'add' => 'Create', 'view' => 'View', 'all' => 'All']],
        'trc_production_plan' => [
            'label' => 'Production Plan',
            // 'approve' gates Confirm (garment-unit generation) and any
            // qty-decrease-driven removal — see PlanConfirmService.
            'permissions' => $crud + ['approve' => 'Approve/Confirm'],
        ],
        'trc_production_plan_import' => ['label' => 'Production Plan Import', 'permissions' => ['add' => 'Create', 'all' => 'All']],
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
        'trc_style_workflow' => ['label' => 'Style Workflow Routes', 'permissions' => $crud],
        'trc_capacity_plan' => ['label' => 'Capacity Planning (IE)', 'permissions' => $crud],
    ],
];
