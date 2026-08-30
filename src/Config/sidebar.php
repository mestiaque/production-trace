<?php

$base = '/admin/production-trace';

return [
    [
        'group_title' => '',
        [
            'title'      => 'Production Management',
            'icon'       => 'fa-solid fa-barcode',
            'icon_color' => 'text-purple',
            'permission' => '',
            'order'      => 14,
            'children'   => [
                // ['title' => 'User Guideline', 'icon' => 'fa-solid fa-book-open', 'icon_color' => 'text-purple', 'permission' => '', 'route' => "$base/guide"],
                ['title' => 'Dashboard', 'icon' => 'fa-solid fa-gauge-high', 'icon_color' => 'text-purple', 'permission' => 'trc_reports', 'route' => "$base/dashboard"],
                [
                    'title'      => 'Masters',
                    'icon'       => 'fa-solid fa-database',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Seasons', 'icon' => 'fa-solid fa-snowflake', 'icon_color' => 'text-purple', 'permission' => 'trc_season', 'route' => "$base/seasons"],
                        ['title' => 'Products', 'icon' => 'fa-solid fa-shirt', 'icon_color' => 'text-purple', 'permission' => 'trc_product', 'route' => "$base/products"],
                        ['title' => 'Size Groups', 'icon' => 'fa-solid fa-ruler', 'icon_color' => 'text-purple', 'permission' => 'trc_size_group', 'route' => "$base/size-groups"],
                        ['title' => 'Fabrics', 'icon' => 'fa-solid fa-scroll', 'icon_color' => 'text-purple', 'permission' => 'trc_fabric', 'route' => "$base/fabrics"],
                        ['title' => 'Trims', 'icon' => 'fa-solid fa-thumbtack', 'icon_color' => 'text-purple', 'permission' => 'trc_trim', 'route' => "$base/trims"],
                        ['title' => 'Parts', 'icon' => 'fa-solid fa-puzzle-piece', 'icon_color' => 'text-purple', 'permission' => 'trc_part', 'route' => "$base/parts"],
                        ['title' => 'Style ↔ Part Mapping', 'icon' => 'fa-solid fa-link', 'icon_color' => 'text-purple', 'permission' => 'trc_style_part', 'route' => "$base/style-parts"],
                        ['title' => 'Lines', 'icon' => 'fa-solid fa-diagram-project', 'icon_color' => 'text-purple', 'permission' => 'trc_line', 'route' => "$base/lines"],
                        ['title' => 'Operators', 'icon' => 'fa-solid fa-user-gear', 'icon_color' => 'text-purple', 'permission' => 'trc_operator', 'route' => "$base/operators"],
                        ['title' => 'Departments', 'icon' => 'fa-solid fa-sitemap', 'icon_color' => 'text-purple', 'permission' => 'trc_department', 'route' => "$base/departments"],
                        ['title' => 'Defect Types', 'icon' => 'fa-solid fa-bug', 'icon_color' => 'text-purple', 'permission' => 'trc_defect_type', 'route' => "$base/defect-types"],
                        ['title' => 'Vendors', 'icon' => 'fa-solid fa-truck-field', 'icon_color' => 'text-purple', 'permission' => 'trc_vendor', 'route' => "$base/vendors"],
                        ['title' => 'Warehouses', 'icon' => 'fa-solid fa-warehouse', 'icon_color' => 'text-purple', 'permission' => 'trc_warehouse', 'route' => "$base/warehouses"],
                        ['title' => 'Locations', 'icon' => 'fa-solid fa-location-dot', 'icon_color' => 'text-purple', 'permission' => 'trc_location', 'route' => "$base/locations"],
                        ['title' => 'Machines', 'icon' => 'fa-solid fa-gears', 'icon_color' => 'text-purple', 'permission' => 'trc_machine', 'route' => "$base/machines"],
                        ['title' => 'Workflow Stages', 'icon' => 'fa-solid fa-route', 'icon_color' => 'text-purple', 'permission' => 'trc_workflow_stage', 'route' => "$base/workflow-stages"],
                        ['title' => 'Style Workflow Routes', 'icon' => 'fa-solid fa-diagram-next', 'icon_color' => 'text-purple', 'permission' => 'trc_style_workflow', 'route' => "$base/style-workflows"],
                    ],
                ],
                // ['title' => 'User Guideline', 'icon' => 'fa-solid fa-book-open', 'icon_color' => 'text-purple', 'permission' => '', 'route' => "$base/guide"],
                ['title' => 'Scan', 'icon' => 'fa-solid fa-barcode', 'icon_color' => 'text-purple', 'permission' => 'trc_barcode', 'route' => "$base/scan"],
                ['title' => 'Production Plan', 'icon' => 'fa-solid fa-clipboard-list', 'icon_color' => 'text-purple', 'permission' => 'trc_production_plan', 'route' => "$base/production-plans"],
                ['title' => 'Import Plan', 'icon' => 'fa-solid fa-file-import', 'icon_color' => 'text-purple', 'permission' => 'trc_production_plan_import', 'route' => "$base/production-plans/import"],
                ['title' => 'Capacity Planning (IE)', 'icon' => 'fa-solid fa-gauge', 'icon_color' => 'text-purple', 'permission' => 'trc_capacity_plan', 'route' => "$base/capacity-plans"],
                [
                    'title'      => 'Fabric',
                    'icon'       => 'fa-solid fa-scroll',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Fabric Receipts', 'icon' => 'fa-solid fa-truck-ramp-box', 'icon_color' => 'text-purple', 'permission' => 'trc_fabric_receipt', 'route' => "$base/fabric-receipts"],
                        ['title' => 'Fabric Rolls', 'icon' => 'fa-solid fa-toilet-paper', 'icon_color' => 'text-purple', 'permission' => 'trc_fabric_receipt', 'route' => "$base/fabric-rolls"],
                        ['title' => 'Fabric QC (4-Point)', 'icon' => 'fa-solid fa-magnifying-glass', 'icon_color' => 'text-purple', 'permission' => 'trc_fabric_inspection', 'route' => "$base/fabric-inspections"],
                        ['title' => 'Issue to Cutting', 'icon' => 'fa-solid fa-arrow-right-from-bracket', 'icon_color' => 'text-purple', 'permission' => 'trc_fabric_issue', 'route' => "$base/fabric-issues"],
                    ],
                ],
                [
                    'title'      => 'Cutting',
                    'icon'       => 'fa-solid fa-scissors',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Cuttings', 'icon' => 'fa-solid fa-scissors', 'icon_color' => 'text-purple', 'permission' => 'trc_cutting', 'route' => "$base/cuttings"],
                        ['title' => 'Bundles', 'icon' => 'fa-solid fa-box-archive', 'icon_color' => 'text-purple', 'permission' => 'trc_cutting', 'route' => "$base/bundles"],
                        ['title' => 'Bundle QC (Scan)', 'icon' => 'fa-solid fa-magnifying-glass-chart', 'icon_color' => 'text-purple', 'permission' => 'trc_bundle_qc', 'route' => "$base/bundle-qc"],
                        ['title' => 'Replacement Cutting', 'icon' => 'fa-solid fa-rotate', 'icon_color' => 'text-purple', 'permission' => 'trc_replacement_cutting', 'route' => "$base/replacement-cuttings"],
                    ],
                ],
                [
                    'title'      => 'Embroidery & Print',
                    'icon'       => 'fa-solid fa-stamp',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Process Jobs', 'icon' => 'fa-solid fa-stamp', 'icon_color' => 'text-purple', 'permission' => 'trc_part_process', 'route' => "$base/part-process-jobs"],
                    ],
                ],
                [
                    'title'      => 'Sewing',
                    'icon'       => 'fa-solid fa-shirt',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Bundle Input Scan', 'icon' => 'fa-solid fa-arrow-right-to-bracket', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_input', 'route' => "$base/sewing-inputs"],
                        ['title' => 'Piece Output Scan', 'icon' => 'fa-solid fa-arrow-right-from-bracket', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_output', 'route' => "$base/sewing-outputs"],
                        ['title' => 'Target vs Output Board', 'icon' => 'fa-solid fa-chart-column', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_board', 'route' => "$base/sewing-board"],
                        ['title' => 'Sewing QC — Endline Scan', 'icon' => 'fa-solid fa-magnifying-glass', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_qc', 'route' => "$base/sewing-qc/endline"],
                        ['title' => 'Sewing QC — Inline Batch', 'icon' => 'fa-solid fa-list-check', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_qc', 'route' => "$base/sewing-qc/inline"],
                        ['title' => 'DHU / Pareto Report', 'icon' => 'fa-solid fa-chart-pie', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_qc', 'route' => "$base/sewing-qc/report"],
                        ['title' => 'Rework Logs', 'icon' => 'fa-solid fa-rotate-left', 'icon_color' => 'text-purple', 'permission' => 'trc_sewing_qc', 'route' => "$base/rework-logs"],
                    ],
                ],
                [
                    'title'      => 'Washing & Garment Print',
                    'icon'       => 'fa-solid fa-soap',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Process Jobs', 'icon' => 'fa-solid fa-soap', 'icon_color' => 'text-purple', 'permission' => 'trc_garment_process', 'route' => "$base/garment-process-jobs"],
                    ],
                ],
                [
                    'title'      => 'Finishing & Final QC',
                    'icon'       => 'fa-solid fa-check-double',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Finishing Scan', 'icon' => 'fa-solid fa-list-check', 'icon_color' => 'text-purple', 'permission' => 'trc_finishing', 'route' => "$base/finishing"],
                        ['title' => 'Internal Final QC (AQL)', 'icon' => 'fa-solid fa-clipboard-check', 'icon_color' => 'text-purple', 'permission' => 'trc_internal_final_qc', 'route' => "$base/internal-final-qc"],
                        ['title' => 'Buyer Inspection & Approval', 'icon' => 'fa-solid fa-user-tie', 'icon_color' => 'text-purple', 'permission' => 'trc_buyer_inspection', 'route' => "$base/buyer-inspections"],
                    ],
                ],
                [
                    'title'      => 'Packing',
                    'icon'       => 'fa-solid fa-box',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Packing Lists', 'icon' => 'fa-solid fa-box', 'icon_color' => 'text-purple', 'permission' => 'trc_packing_list', 'route' => "$base/packing-lists"],
                    ],
                ],
                [
                    'title'      => 'FG Store & Dispatch',
                    'icon'       => 'fa-solid fa-warehouse',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'FG Receipts', 'icon' => 'fa-solid fa-dolly', 'icon_color' => 'text-purple', 'permission' => 'trc_fg_receipt', 'route' => "$base/fg-receipts"],
                        ['title' => 'FG Stock Report', 'icon' => 'fa-solid fa-boxes-stacked', 'icon_color' => 'text-purple', 'permission' => 'trc_fg_stock', 'route' => "$base/fg-stock"],
                        ['title' => 'Shipments', 'icon' => 'fa-solid fa-ship', 'icon_color' => 'text-purple', 'permission' => 'trc_shipment', 'route' => "$base/shipments"],
                    ],
                ],
                [
                    'title'      => 'Reports & Dashboards',
                    'icon'       => 'fa-solid fa-chart-line',
                    'icon_color' => 'text-purple',
                    'permission' => '',
                    'children'   => [
                        ['title' => 'Daily Target/Achievement/DHU', 'icon' => 'fa-solid fa-table-list', 'icon_color' => 'text-purple', 'permission' => 'trc_reports', 'route' => "$base/reports/daily-kpi"],
                        ['title' => 'Order/PO Status', 'icon' => 'fa-solid fa-list-check', 'icon_color' => 'text-purple', 'permission' => 'trc_reports', 'route' => "$base/reports/order-status"],
                        ['title' => 'WIP Report', 'icon' => 'fa-solid fa-layer-group', 'icon_color' => 'text-purple', 'permission' => 'trc_reports', 'route' => "$base/reports/wip"],
                    ],
                ],
            ],
        ],
    ],
];
