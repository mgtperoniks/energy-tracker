<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MachineDashboardController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    // 1. OVERVIEW
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 2. MONITORING
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/meters/{id?}', [\App\Http\Controllers\MachineDashboardController::class, 'show'])->name('meters');
        Route::get('/meters/{id}/export', [\App\Http\Controllers\MachineDashboardController::class, 'export'])->name('meters.export');
        // Placeholder to prevent RouteNotFoundException in navigation
        Route::get('/environmental', [\App\Http\Controllers\EnvironmentalController::class, 'index'])->name('environmental');
        Route::get('/environmental/export/excel', [\App\Http\Controllers\EnvironmentalController::class, 'exportExcel'])->name('environmental.export.excel');
        Route::get('/environmental/export/pdf', [\App\Http\Controllers\EnvironmentalController::class, 'exportPdf'])->name('environmental.export.pdf');
        Route::get('/flowmeter', [\App\Http\Controllers\FlowmeterController::class, 'index'])->name('flowmeter');
        Route::get('/flowmeter/export/excel', [\App\Http\Controllers\FlowmeterController::class, 'exportExcel'])->name('flowmeter.export.excel');
        Route::get('/flowmeter/export/pdf', [\App\Http\Controllers\FlowmeterController::class, 'exportPdf'])->name('flowmeter.export.pdf');
        Route::get('/system-health', [\App\Http\Controllers\SystemHealthController::class, 'index'])->name('health');
    });

    // 3. ANALYTICS
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/operational', [\App\Http\Controllers\ReportController::class, 'operational'])->name('operational');
        Route::get('/operational/export', [\App\Http\Controllers\ReportController::class, 'exportOperational'])->name('operational.export');
        Route::get('/operational/pdf', [\App\Http\Controllers\ReportController::class, 'exportOperationalPdf'])->name('operational.pdf');
        Route::get('/accounting', [\App\Http\Controllers\ReportController::class, 'accounting'])->name('accounting');
        Route::get('/accounting/export', [\App\Http\Controllers\ReportController::class, 'exportAccounting'])->name('accounting.export');
        Route::get('/accounting/pdf', [\App\Http\Controllers\ReportController::class, 'exportAccountingPdf'])->name('accounting.pdf');
        Route::get('/audit', [\App\Http\Controllers\AuditController::class, 'index'])->name('audit');
        Route::post('/audit/{log}/acknowledge', [\App\Http\Controllers\AuditController::class, 'acknowledge'])->name('audit.acknowledge');
        Route::post('/audit/{log}/resolve', [\App\Http\Controllers\AuditController::class, 'resolve'])->name('audit.resolve');
        Route::post('/audit/{log}/ignore', [\App\Http\Controllers\AuditController::class, 'ignore'])->name('audit.ignore');
        Route::post('/audit/{log}/reopen', [\App\Http\Controllers\AuditController::class, 'reopen'])->name('audit.reopen');
        Route::get('/audit/export', [\App\Http\Controllers\AuditController::class, 'export'])->name('audit.export');
        Route::get('/tagging-audit', [\App\Http\Controllers\TaggingAuditController::class, 'index'])->name('tagging-audit');
        Route::get('/historian', [\App\Http\Controllers\ProductionHistorianController::class, 'index'])->name('historian');
        Route::post('/historian/production-results', [\App\Http\Controllers\ProductionHistorianController::class, 'storeProductionResult'])->name('historian.store_production');
        Route::get('/historian/export', [\App\Http\Controllers\ProductionHistorianController::class, 'exportExcel'])->name('historian.export');
        Route::get('/historian/pdf', [\App\Http\Controllers\ProductionHistorianController::class, 'exportPdf'])->name('historian.pdf');
        Route::get('/thermocouple', [\App\Http\Controllers\ThermocoupleReportController::class, 'index'])->name('thermocouple');
        Route::patch('/thermocouple/{measurement}', [\App\Http\Controllers\ThermocoupleReportController::class, 'update'])->name('thermocouple.update');
        Route::get('/thermocouple/export', [\App\Http\Controllers\ThermocoupleReportController::class, 'exportExcel'])->name('thermocouple.export');
        Route::get('/thermocouple/pdf', [\App\Http\Controllers\ThermocoupleReportController::class, 'exportPdf'])->name('thermocouple.pdf');
    });

    // 4. ASSETS
    Route::prefix('assets')->name('assets.')->group(function () {
        Route::get('/departments', [\App\Http\Controllers\AssetController::class, 'departments'])->name('departments');
        Route::get('/machines', [\App\Http\Controllers\AssetController::class, 'machines'])->name('machines');
        Route::post('/machines/update', [\App\Http\Controllers\AssetController::class, 'updateMachine'])->name('machines.update');
        
        // Device Registry
        Route::get('/devices', [\App\Http\Controllers\AssetController::class, 'devices'])->name('devices');
        Route::get('/devices/export/pdf', [\App\Http\Controllers\AssetController::class, 'exportPdf'])->name('devices.pdf');
        Route::get('/devices/{id}', [\App\Http\Controllers\AssetController::class, 'deviceDetail'])->name('devices.show');
        Route::post('/devices/update', [\App\Http\Controllers\AssetController::class, 'updateDevice'])->name('devices.update');
        Route::post('/devices/{id}/documents', [\App\Http\Controllers\AssetController::class, 'uploadDocument'])->name('devices.documents.upload');
        Route::get('/documents/{id}/download', [\App\Http\Controllers\AssetController::class, 'downloadDocument'])->name('documents.download');
        Route::delete('/documents/{id}', [\App\Http\Controllers\AssetController::class, 'deleteDocument'])->name('documents.delete');

        // Infrastructure (Gateways & RS485 Buses)
        Route::get('/infrastructure', [\App\Http\Controllers\AssetController::class, 'infrastructure'])->name('infrastructure');
        Route::post('/gateways', [\App\Http\Controllers\AssetController::class, 'storeGateway'])->name('gateways.store');
        Route::post('/gateways/update', [\App\Http\Controllers\AssetController::class, 'updateGateway'])->name('gateways.update');
        Route::post('/buses', [\App\Http\Controllers\AssetController::class, 'storeBus'])->name('buses.store');
        Route::post('/buses/update', [\App\Http\Controllers\AssetController::class, 'updateBus'])->name('buses.update');

        Route::get('/sensors', [\App\Http\Controllers\AssetController::class, 'sensors'])->name('sensors');
    });

    // 5. ADMINISTRATION
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/tariffs', [\App\Http\Controllers\AdminController::class, 'tariffs'])->name('tariffs');
        Route::post('/tariffs', [\App\Http\Controllers\AdminController::class, 'storeTariff'])->name('tariffs.store');
        Route::get('/thresholds', [\App\Http\Controllers\AdminController::class, 'thresholds'])->name('thresholds');
        Route::post('/thresholds', [\App\Http\Controllers\AdminController::class, 'updateThresholds'])->name('thresholds.update');
        Route::get('/device-config', [\App\Http\Controllers\AdminController::class, 'deviceConfig'])->name('device-config');
        Route::post('/device-config', [\App\Http\Controllers\AdminController::class, 'updateDeviceConfig'])->name('device-config.update');
        Route::get('/poller-logs', [\App\Http\Controllers\AdminController::class, 'pollerLogs'])->name('poller-logs');
        Route::get('/reset-history', [\App\Http\Controllers\AdminController::class, 'resetHistory'])->name('reset-history');
        Route::get('/deployment-health', [\App\Http\Controllers\AdminController::class, 'deploymentHealth'])->name('deployment-health');
        
        // 6. PRODUCTION OBSERVATION CHECKLIST
        Route::prefix('checklists')->name('checklists.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ProductionChecklistController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\ProductionChecklistController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\ProductionChecklistController::class, 'store'])->name('store');
            Route::get('/{checklist}/pdf', [\App\Http\Controllers\ProductionChecklistController::class, 'exportPdf'])->name('pdf');
        });
    });

    // API / AJAX Routes
    Route::prefix('api/notifications')->name('api.notifications.')->group(function () {
        Route::get('/count', [\App\Http\Controllers\NotificationController::class, 'count'])->name('count');
        Route::get('/latest', [\App\Http\Controllers\NotificationController::class, 'latest'])->name('latest');
        Route::post('/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read'])->name('read');
        Route::post('/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('read-all');
    });

    Route::get('/api/charts/device', [\App\Http\Controllers\Api\ChartController::class, 'getDeviceChart'])->name('api.charts.device');
    Route::get('/api/charts/facility', [\App\Http\Controllers\Api\ChartController::class, 'getFacilityChart'])->name('api.charts.facility');

    // 7. TAGGING SYSTEM (Forensic Historian)
    Route::prefix('api')->group(function () {
        Route::get('/machines/{id}/tags', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'index']);
        Route::get('/machines/{id}/tags/export', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'export'])->name('tags.export');
        Route::post('/machines/{id}/tags', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'store']);
        Route::put('/tags/{tagId}', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'update']);
        Route::delete('/tags/{tagId}', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'destroy']);
        Route::get('/machines/{id}/phases', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'phases']);
        Route::get('/machines/{id}/phases/export', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'exportPhases'])->name('phases.export');
        Route::get('/machines/{id}/phases/pdf', [\App\Http\Controllers\Api\OperationalEventTagController::class, 'exportPhasesPdf'])->name('phases.pdf');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Backward Compatibility Redirects
Route::get('/machines/{id}', function ($id) {
    return redirect()->route('monitoring.meters', ['id' => $id]);
});

