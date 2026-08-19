<?php

use Illuminate\Support\Facades\Route;
use ME\ProductionTrace\Http\Controllers\TrcDefectTypeController;
use ME\ProductionTrace\Http\Controllers\TrcDepartmentController;
use ME\ProductionTrace\Http\Controllers\TrcFabricController;
use ME\ProductionTrace\Http\Controllers\TrcLineController;
use ME\ProductionTrace\Http\Controllers\TrcLocationController;
use ME\ProductionTrace\Http\Controllers\TrcMachineController;
use ME\ProductionTrace\Http\Controllers\TrcOperatorController;
use ME\ProductionTrace\Http\Controllers\TrcPartController;
use ME\ProductionTrace\Http\Controllers\TrcProductController;
use ME\ProductionTrace\Http\Controllers\TrcSeasonController;
use ME\ProductionTrace\Http\Controllers\TrcSizeGroupController;
use ME\ProductionTrace\Http\Controllers\TrcStylePartController;
use ME\ProductionTrace\Http\Controllers\TrcTrimController;
use ME\ProductionTrace\Http\Controllers\TrcVendorController;
use ME\ProductionTrace\Http\Controllers\TrcWarehouseController;
use ME\ProductionTrace\Http\Controllers\TrcWorkflowStageController;

$route = config('production-trace.route');

Route::middleware($route['middleware'] ?? ['web', 'auth'])
    ->prefix($route['prefix'] ?? 'admin/production-trace')
    ->name($route['as'] ?? 'tracing.')
    ->group(function () {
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
    });
