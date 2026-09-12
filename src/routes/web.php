<?php

use Illuminate\Support\Facades\Route;
use ME\ProductionTrace\Http\Controllers\TrcBundleController;
use ME\ProductionTrace\Http\Controllers\TrcGuideController;
use ME\ProductionTrace\Http\Controllers\TrcCuttingController;
use ME\ProductionTrace\Http\Controllers\TrcDefectTypeController;
use ME\ProductionTrace\Http\Controllers\TrcDepartmentController;
use ME\ProductionTrace\Http\Controllers\TrcFabricController;
use ME\ProductionTrace\Http\Controllers\TrcFabricIssueController;
use ME\ProductionTrace\Http\Controllers\TrcFabricInspectionController;
use ME\ProductionTrace\Http\Controllers\TrcFabricReceiptController;
use ME\ProductionTrace\Http\Controllers\TrcFabricRollController;
use ME\ProductionTrace\Http\Controllers\TrcLabelController;
use ME\ProductionTrace\Http\Controllers\TrcLineController;
use ME\ProductionTrace\Http\Controllers\TrcLocationController;
use ME\ProductionTrace\Http\Controllers\TrcMachineController;
use ME\ProductionTrace\Http\Controllers\TrcOperatorController;
use ME\ProductionTrace\Http\Controllers\TrcPartController;
use ME\ProductionTrace\Http\Controllers\TrcProductController;
use ME\ProductionTrace\Http\Controllers\TrcProductionPlanController;
use ME\ProductionTrace\Http\Controllers\TrcProductionPlanImportController;
use ME\ProductionTrace\Http\Controllers\TrcBundleQcController;
use ME\ProductionTrace\Http\Controllers\TrcPartProcessJobController;
use ME\ProductionTrace\Http\Controllers\TrcReplacementCuttingController;
use ME\ProductionTrace\Http\Controllers\TrcSewingBoardController;
use ME\ProductionTrace\Http\Controllers\TrcSewingInputController;
use ME\ProductionTrace\Http\Controllers\TrcSewingOutputController;
use ME\ProductionTrace\Http\Controllers\TrcSewingQcController;
use ME\ProductionTrace\Http\Controllers\TrcGarmentProcessJobController;
use ME\ProductionTrace\Http\Controllers\TrcFinishingController;
use ME\ProductionTrace\Http\Controllers\TrcInternalFinalQcController;
use ME\ProductionTrace\Http\Controllers\TrcBuyerInspectionController;
use ME\ProductionTrace\Http\Controllers\TrcPackingListController;
use ME\ProductionTrace\Http\Controllers\TrcCartonController;
use ME\ProductionTrace\Http\Controllers\TrcFgReceiptController;
use ME\ProductionTrace\Http\Controllers\TrcFgStockController;
use ME\ProductionTrace\Http\Controllers\TrcShipmentController;
use ME\ProductionTrace\Http\Controllers\TrcTraceabilityController;
use ME\ProductionTrace\Http\Controllers\TrcReportController;
use ME\ProductionTrace\Http\Controllers\TrcExtendedReportController;
use ME\ProductionTrace\Http\Controllers\TrcDashboardController;
use ME\ProductionTrace\Http\Controllers\TrcScanController;
use ME\ProductionTrace\Http\Controllers\TrcSeasonController;
use ME\ProductionTrace\Http\Controllers\TrcSizeGroupController;
use ME\ProductionTrace\Http\Controllers\TrcStylePartController;
use ME\ProductionTrace\Http\Controllers\TrcTrimController;
use ME\ProductionTrace\Http\Controllers\TrcVendorController;
use ME\ProductionTrace\Http\Controllers\TrcWarehouseController;
use ME\ProductionTrace\Http\Controllers\TrcCapacityPlanController;
use ME\ProductionTrace\Http\Controllers\TrcStyleWorkflowController;
use ME\ProductionTrace\Http\Controllers\TrcWorkflowStageController;

$route = config('production-trace.route');

Route::middleware($route['middleware'] ?? ['web', 'auth'])
    ->prefix($route['prefix'] ?? 'admin/production-trace')
    ->name($route['as'] ?? 'tracing.')
    ->group(function () {
        // Bangla user guide — standalone reference page, no theme wrapper.
        Route::get('guide', [TrcGuideController::class, 'index'])->name('guide.index');

        // Phase 3 — barcode engine / universal scan (see work/prompt2.md §16, P3).
        Route::get('scan', [TrcScanController::class, 'index'])->name('scan.index');
        Route::post('scan', [TrcScanController::class, 'resolve'])->name('scan.resolve');
        Route::post('scan/{barcode}/reprint', [TrcScanController::class, 'reprint'])->name('scan.reprint');
        Route::get('scan/{barcode}/timeline', [TrcTraceabilityController::class, 'timeline'])->name('scan.timeline');
        Route::get('scan/{barcode}/reverse-trace', [TrcTraceabilityController::class, 'reverseTrace'])->name('scan.reverse-trace');
        Route::get('operators/{operator}/card', [TrcLabelController::class, 'operatorCard'])->name('operators.card');
        Route::get('production-plans/{plan}/labels/pdf', [TrcLabelController::class, 'garmentLabels'])->name('production-plans.labels.pdf');
        Route::get('cartons/{carton}/label', [TrcLabelController::class, 'carton'])->name('cartons.label');

        // Phase 4 — Fabric Receive, 4-Point QC, Roll Label, Issue to Cutting
        // (see work/prompt2.md §16, P4).
        Route::get('fabric-rolls/{roll}/label', [TrcLabelController::class, 'fabricRoll'])->name('fabric-rolls.label');
        Route::get('fabric-rolls', [TrcFabricRollController::class, 'index'])->name('fabric-rolls.index');
        Route::resource('fabric-receipts', TrcFabricReceiptController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy'])
            ->parameters(['fabric-receipts' => 'receipt'])
            ->names('fabric-receipts');
        Route::resource('fabric-inspections', TrcFabricInspectionController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['fabric-inspections' => 'inspection'])
            ->names('fabric-inspections');
        Route::resource('fabric-issues', TrcFabricIssueController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['fabric-issues' => 'issue'])
            ->names('fabric-issues');

        // Phase 5 — Cutting, Part Labels & Bundling (see work/prompt2.md §16, P5).
        Route::get('bundles/{bundle}/label', [TrcLabelController::class, 'bundle'])->name('bundles.label');
        Route::get('bundles', [TrcBundleController::class, 'index'])->name('bundles.index');
        Route::get('cuttings/{cutting}/bundle-labels', [TrcLabelController::class, 'cuttingBundleLabels'])->name('cuttings.bundle-labels');
        Route::post('cuttings/{cutting}/generate-bundles', [TrcCuttingController::class, 'generateBundles'])->name('cuttings.generate-bundles');
        Route::resource('cuttings', TrcCuttingController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->names('cuttings');

        // Phase 6 — Bundle QC (scan) + Replacement Cutting + Completeness
        // Gate (see work/prompt2.md §16, P6, Module 04).
        Route::get('bundle-qc', [TrcBundleQcController::class, 'index'])->name('bundle-qc.index');
        Route::post('bundle-qc/resolve', [TrcBundleQcController::class, 'resolve'])->name('bundle-qc.resolve');
        Route::get('bundle-qc/create', [TrcBundleQcController::class, 'create'])->name('bundle-qc.create');
        Route::post('bundle-qc', [TrcBundleQcController::class, 'store'])->name('bundle-qc.store');
        Route::get('bundle-qc/{inspection}', [TrcBundleQcController::class, 'show'])->name('bundle-qc.show');
        Route::get('replacement-cuttings', [TrcReplacementCuttingController::class, 'index'])->name('replacement-cuttings.index');
        Route::post('replacement-cuttings/{replacement_cutting}/record-cut', [TrcReplacementCuttingController::class, 'recordCut'])->name('replacement-cuttings.record-cut');

        // Phase 7 — Embroidery & Part Print (see work/prompt2.md §16, P7,
        // Module 05). Action routes are registered before the resource so
        // "{job}/add-bundle" etc. never collide with the {job} wildcard.
        Route::post('part-process-jobs/{job}/add-bundle', [TrcPartProcessJobController::class, 'addBundle'])->name('part-process-jobs.add-bundle');
        Route::post('part-process-jobs/{job}/close', [TrcPartProcessJobController::class, 'close'])->name('part-process-jobs.close');
        Route::post('part-process-job-items/{item}/receive', [TrcPartProcessJobController::class, 'receive'])->name('part-process-job-items.receive');
        Route::post('part-process-jobs/qc', [TrcPartProcessJobController::class, 'qc'])->name('part-process-jobs.qc');
        Route::resource('part-process-jobs', TrcPartProcessJobController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['part-process-jobs' => 'job'])
            ->names('part-process-jobs');

        // Phase 8 — Sewing / Assembly (see work/prompt2.md §16, P8, Module 06).
        Route::get('sewing-inputs', [TrcSewingInputController::class, 'index'])->name('sewing-inputs.index');
        Route::post('sewing-inputs', [TrcSewingInputController::class, 'store'])->name('sewing-inputs.store');
        Route::get('sewing-outputs', [TrcSewingOutputController::class, 'index'])->name('sewing-outputs.index');
        Route::post('sewing-outputs', [TrcSewingOutputController::class, 'store'])->name('sewing-outputs.store');
        Route::get('sewing-board', [TrcSewingBoardController::class, 'index'])->name('sewing-board.index');
        Route::post('sewing-board/target', [TrcSewingBoardController::class, 'setTarget'])->name('sewing-board.set-target');

        // Phase 9 — Sewing QC, DHU, Rework (see work/prompt2.md §16, P9, Module 07).
        Route::get('sewing-qc/endline', [TrcSewingQcController::class, 'endline'])->name('sewing-qc.endline');
        Route::post('sewing-qc/endline', [TrcSewingQcController::class, 'endlineStore'])->name('sewing-qc.endline.store');
        Route::get('sewing-qc/inline', [TrcSewingQcController::class, 'inline'])->name('sewing-qc.inline');
        Route::post('sewing-qc/inline', [TrcSewingQcController::class, 'inlineStore'])->name('sewing-qc.inline.store');
        Route::get('sewing-qc/report', [TrcSewingQcController::class, 'report'])->name('sewing-qc.report');
        Route::get('rework-logs', [TrcSewingQcController::class, 'reworkLogs'])->name('rework-logs.index');

        // Phase 10 — Washing & Garment Print (see work/prompt2.md §16, P10, Module 08).
        Route::post('garment-process-jobs/{job}/add-garment', [TrcGarmentProcessJobController::class, 'addGarment'])->name('garment-process-jobs.add-garment');
        Route::post('garment-process-jobs/{job}/close', [TrcGarmentProcessJobController::class, 'close'])->name('garment-process-jobs.close');
        Route::post('garment-process-job-items/{item}/receive', [TrcGarmentProcessJobController::class, 'receive'])->name('garment-process-job-items.receive');
        Route::post('garment-process-jobs/qc', [TrcGarmentProcessJobController::class, 'qc'])->name('garment-process-jobs.qc');
        Route::resource('garment-process-jobs', TrcGarmentProcessJobController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['garment-process-jobs' => 'job'])
            ->names('garment-process-jobs');

        // Phase 11 — Finishing + Internal Final QC / AQL (see work/prompt2.md
        // §16, P11, Modules 09 + 10).
        Route::get('finishing', [TrcFinishingController::class, 'index'])->name('finishing.index');
        Route::post('finishing/scan-in', [TrcFinishingController::class, 'scanIn'])->name('finishing.scan-in');
        Route::get('finishing/records/{record}', [TrcFinishingController::class, 'show'])->name('finishing.records.show');
        Route::post('finishing/records/{record}/checklist', [TrcFinishingController::class, 'updateChecklist'])->name('finishing.records.checklist');
        Route::post('finishing/records/{record}/clear-metal', [TrcFinishingController::class, 'clearMetalBlock'])->name('finishing.records.clear-metal');
        Route::post('finishing/records/{record}/output', [TrcFinishingController::class, 'scanOut'])->name('finishing.records.output');

        Route::get('internal-final-qc/aql-lookup', [TrcInternalFinalQcController::class, 'lookupAql'])->name('internal-final-qc.aql-lookup');
        Route::resource('internal-final-qc', TrcInternalFinalQcController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['internal-final-qc' => 'inspection'])
            ->names('internal-final-qc');

        // Phase 12 — Buyer Final QC + Approval/Release (see work/prompt2.md
        // §16, P12, Modules 11 + 12).
        Route::post('buyer-inspections/{inspection}/re-inspect', [TrcBuyerInspectionController::class, 'reInspectCreate'])->name('buyer-inspections.re-inspect');
        Route::post('buyer-inspections/{inspection}/approve', [TrcBuyerInspectionController::class, 'approve'])->name('buyer-inspections.approve');
        Route::resource('buyer-inspections', TrcBuyerInspectionController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['buyer-inspections' => 'inspection'])
            ->names('buyer-inspections');

        // Phase 13 — Packing List, Carton Packing Scan, Carton Label (see
        // work/prompt2.md §16, P13, Module 13).
        Route::post('packing-lists/{packing_list}/ratios', [TrcPackingListController::class, 'setRatios'])->name('packing-lists.ratios');
        Route::post('packing-lists/{packing_list}/open-carton', [TrcPackingListController::class, 'openCarton'])->name('packing-lists.open-carton');
        Route::post('packing-lists/{packing_list}/complete', [TrcPackingListController::class, 'complete'])->name('packing-lists.complete');
        Route::resource('packing-lists', TrcPackingListController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['packing-lists' => 'packing_list'])
            ->names('packing-lists');

        Route::get('cartons/{carton}', [TrcCartonController::class, 'show'])->name('cartons.show');
        Route::post('cartons/{carton}/scan', [TrcCartonController::class, 'scan'])->name('cartons.scan');
        Route::post('cartons/{carton}/close', [TrcCartonController::class, 'close'])->name('cartons.close');
        Route::post('cartons/{carton}/reopen', [TrcCartonController::class, 'reopen'])->name('cartons.reopen');

        // Phase 14 — FG Store & Dispatch (see work/prompt2.md §16, P14, Module 14).
        Route::get('fg-stock', [TrcFgStockController::class, 'index'])->name('fg-stock.index');
        Route::post('fg-receipts/create', [TrcFgReceiptController::class, 'create'])->name('fg-receipts.create');
        Route::post('fg-receipts/{receipt}/scan', [TrcFgReceiptController::class, 'scan'])->name('fg-receipts.scan');
        Route::resource('fg-receipts', TrcFgReceiptController::class)
            ->only(['index', 'show'])
            ->parameters(['fg-receipts' => 'receipt'])
            ->names('fg-receipts');

        Route::post('shipments/{shipment}/add-carton', [TrcShipmentController::class, 'addCarton'])->name('shipments.add-carton');
        Route::post('shipments/{shipment}/dispatch', [TrcShipmentController::class, 'dispatch'])->name('shipments.dispatch');
        Route::post('plan-lines/{plan_line}/short-close', [TrcShipmentController::class, 'shortClose'])->name('plan-lines.short-close');
        Route::resource('shipments', TrcShipmentController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->names('shipments');

        // Phase 16 — Daily Target/Achievement/DHU report + reports +
        // management dashboard (see work/prompt2.md §16, P16, Module 16).
        Route::get('dashboard', [TrcDashboardController::class, 'management'])->name('dashboard.management');
        Route::get('reports/daily-kpi', [TrcReportController::class, 'dailyKpi'])->name('reports.daily-kpi');
        Route::get('reports/daily-kpi/export', [TrcReportController::class, 'dailyKpiExport'])->name('reports.daily-kpi.export');
        Route::post('reports/daily-target', [TrcReportController::class, 'setTarget'])->name('reports.daily-target');
        Route::get('reports/order-status', [TrcReportController::class, 'orderStatus'])->name('reports.order-status');
        Route::get('reports/wip', [TrcReportController::class, 'wip'])->name('reports.wip');

        // src/work/report.md — the 6 extended daily reports built on top
        // of data already tracked across production-trace + merchandising-
        // trace (see TrcExtendedReportService for the column→source mapping).
        Route::get('reports/extended', [TrcExtendedReportController::class, 'index'])->name('reports.extended.index');
        Route::get('reports/extended/{key}', [TrcExtendedReportController::class, 'show'])->name('reports.extended.show');
        Route::get('reports/extended/{key}/export/excel', [TrcExtendedReportController::class, 'exportExcel'])->name('reports.extended.export.excel');
        Route::get('reports/extended/{key}/export/pdf', [TrcExtendedReportController::class, 'exportPdf'])->name('reports.extended.export.pdf');
        Route::post('reports/extended/quality-action', [TrcExtendedReportController::class, 'saveQualityAction'])->name('reports.extended.quality-action.save');

        // Phase 2 — Production Plan (see work/prompt2.md §16, P2). Import
        // routes are registered before the {plan} resource so "import"
        // never gets captured by the {plan} wildcard binding.
        Route::get('production-plans/import', [TrcProductionPlanImportController::class, 'create'])->name('production-plans.import.create');
        Route::post('production-plans/import/preview', [TrcProductionPlanImportController::class, 'preview'])->name('production-plans.import.preview');
        Route::post('production-plans/import/commit', [TrcProductionPlanImportController::class, 'commit'])->name('production-plans.import.commit');
        Route::get('production-plans/{plan}/labels', [TrcProductionPlanController::class, 'labels'])->name('production-plans.labels');
        Route::post('production-plans/{plan}/confirm', [TrcProductionPlanController::class, 'confirm'])->name('production-plans.confirm');
        Route::resource('production-plans', TrcProductionPlanController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
            ->parameters(['production-plans' => 'plan'])
            ->names('production-plans');

        // Phase 1 — master data only (see work/prompt2.md §16, P1).
        Route::resource('seasons', TrcSeasonController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('products', TrcProductController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('size-groups', TrcSizeGroupController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['size-groups' => 'size_group'])
            ->names('size_groups');
        Route::resource('fabrics', TrcFabricController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('trims', TrcTrimController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('parts', TrcPartController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('style-parts', TrcStylePartController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['style-parts' => 'style_part'])
            ->names('style_parts');
        Route::resource('lines', TrcLineController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('operators', TrcOperatorController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('departments', TrcDepartmentController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('defect-types', TrcDefectTypeController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['defect-types' => 'defect_type'])
            ->names('defect_types');
        Route::resource('vendors', TrcVendorController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('warehouses', TrcWarehouseController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('locations', TrcLocationController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('machines', TrcMachineController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('workflow-stages', TrcWorkflowStageController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['workflow-stages' => 'workflow_stage'])
            ->names('workflow_stages');
        Route::resource('style-workflows', TrcStyleWorkflowController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['style-workflows' => 'style_workflow'])
            ->names('style_workflows');
        Route::resource('capacity-plans', TrcCapacityPlanController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['capacity-plans' => 'capacity_plan'])
            ->names('capacity_plans');
    });
