<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\WaterMeterController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\GuarantorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RateController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReaderRouteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\MobileApiDocsController;
use App\Http\Controllers\SmsNotificationController;
use App\Http\Controllers\MonthlyActiveReportController;
use App\Http\Controllers\CustomerSummaryReportController;
use App\Http\Controllers\ReaderRouteReportController;
use App\Http\Controllers\MissedReadingReportController;
use App\Http\Controllers\ReaderStatisticsController;
use App\Http\Controllers\OfficeReportController;
use App\Http\Controllers\ReportHubController;
use App\Http\Controllers\BulkSmsController;
use App\Http\Controllers\SmsLinkController;
use App\Http\Controllers\SmsSettingsController;
use App\Http\Controllers\SmsUsageController;
use App\Http\Controllers\SmsTopUpController;
use App\Http\Controllers\SmsTemplateController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentCollectionController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\SystemControlController;
use App\Http\Controllers\MobileAppDownloadController;

// Redirect root to login for admin access
Route::get('/', function () {
    return redirect()->route('login');
});

// Public About page
Route::get('/about', function () {
    return view('about');
})->name('about');

Route::middleware('signed.flexible')->group(function () {
    Route::get('/sms-link/bills/{bill}', [SmsLinkController::class, 'bill'])->name('sms.bill');
    Route::get('/sms-link/receipts/{payment}', [SmsLinkController::class, 'receipt'])->name('sms.receipt');
    Route::get('/sms-link/customers/{customer}/due', [SmsLinkController::class, 'due'])->name('sms.due');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('changelog', 'changelog')->name('changelog');
});

// System Control Routes (for admin/super admin only)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/system/status', [SystemControlController::class, 'status'])->name('system.status');
    Route::post('/system/enable', [SystemControlController::class, 'enable'])->name('system.enable');
    Route::post('/system/disable', [SystemControlController::class, 'disable'])->name('system.disable');
    Route::post('/system/toggle', [SystemControlController::class, 'toggle'])->name('system.toggle');
    Route::get('/system/get-status', [SystemControlController::class, 'getStatus'])->name('system.get-status');
});

// System disabled page (accessible to all authenticated users)
Route::middleware(['auth'])->group(function () {
    Route::get('/system/disabled', [SystemControlController::class, 'disabled'])->name('system.disabled');
});

// ALWAYS ACCESSIBLE ROUTES (viewing and payments only)
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard (always accessible)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/operations', [OperationsController::class, 'index'])->name('operations.index');
    
    // Profile (always accessible)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // View-only customer routes (always accessible)
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::get('customers/{customer}/meters', [CustomerController::class, 'meters'])->name('customers.meters');
    Route::get('customers/{customer}/bills', [CustomerController::class, 'bills'])->name('customers.bills');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    
    // View-only bill routes (always accessible) 
    Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
    Route::get('/bills/{bill}', [BillController::class, 'show'])->whereNumber('bill')->name('bills.show');
    Route::get('bills/{bill}/print', [BillController::class, 'print'])->name('bills.print');
    Route::get('bills/{bill}/pdf', [BillController::class, 'pdf'])->name('bills.pdf');
    Route::get('payments/collect', [PaymentCollectionController::class, 'index'])->name('payments.collect');
    Route::post('payments/collect', [PaymentCollectionController::class, 'store'])->name('payments.collect.store');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'print'])->name('payments.receipt');
    Route::get('payments/{payment}/pdf', [PaymentController::class, 'pdf'])->name('payments.pdf');
    Route::post('payments/{payment}/send-sms', [PaymentController::class, 'sendSms'])->name('payments.send-sms');
    Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
    Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    Route::get('bills/data/ajax', [BillController::class, 'getBillsData'])->name('bills.data');
    
    // Payment routes (always accessible)
    Route::post('bills/{bill}/payment', [BillController::class, 'recordPayment'])->name('bills.payment');
});

// SYSTEM-CONTROLLED ROUTES (disabled when system is off)
Route::middleware(['auth', 'verified', 'system.check'])->group(function () {
    
    // User Management (admin only)
    Route::resource('users', UserController::class);
    Route::get('reader-routes/customers/search', [ReaderRouteController::class, 'searchCustomers'])->name('reader-routes.customers.search');
    Route::get('reader-routes', [ReaderRouteController::class, 'index'])->name('reader-routes.index');
    Route::get('reader-routes/{user}/edit', [ReaderRouteController::class, 'edit'])->name('reader-routes.edit');
    Route::put('reader-routes/{user}', [ReaderRouteController::class, 'update'])->name('reader-routes.update');
    
    // Settings routes (system management)
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/map-key', [SettingsController::class, 'updateMapKey'])->name('map-key');
        Route::put('/reading-limit', [SettingsController::class, 'updateReadingLimit'])->name('reading-limit');
        Route::put('/mobile-maintenance', [SettingsController::class, 'updateMobileMaintenance'])->name('mobile-maintenance');
        Route::put('/initial-readings-access', [SettingsController::class, 'updateInitialReadingsAccess'])->name('initial-readings-access');
        
        // Division routes
        Route::post('/divisions', [SettingsController::class, 'storeDivision'])->name('divisions.store');
        Route::put('/divisions/{division}', [SettingsController::class, 'updateDivision'])->name('divisions.update');
        Route::delete('/divisions/{division}', [SettingsController::class, 'destroyDivision'])->name('divisions.destroy');
        
        // Customer Type routes
        Route::post('/customer-types', [SettingsController::class, 'storeCustomerType'])->name('customer-types.store');
        Route::put('/customer-types/{customerType}', [SettingsController::class, 'updateCustomerType'])->name('customer-types.update');
        Route::delete('/customer-types/{customerType}', [SettingsController::class, 'destroyCustomerType'])->name('customer-types.destroy');
        
        // Billing Settings routes
        Route::get('/billing', [SettingsController::class, 'billingSettings'])->name('billing.index');
        Route::post('/billing/bulk-update', [SettingsController::class, 'bulkUpdateBillingDates'])->name('billing.bulk-update');
        Route::put('/billing/customer/{customer}', [SettingsController::class, 'updateCustomerBilling'])->name('billing.update-customer');
        Route::post('/billing/calculate-dates', [SettingsController::class, 'calculateBillingDates'])->name('billing.calculate-dates');
        
        // System Billing Configuration routes
        Route::get('/system-billing', [SettingsController::class, 'systemBillingConfig'])->name('system-billing');
        Route::put('/system-billing', [SettingsController::class, 'updateSystemBillingConfig'])->name('system-billing.update');
        Route::post('/system-billing/apply-all', [SettingsController::class, 'applyDefaultBillingToAll'])->name('system-billing.apply-all');
        
        // Rate Management routes
        Route::resource('rates', RateController::class);
        Route::post('rates/{rate}/toggle-status', [RateController::class, 'toggleStatus'])->name('rates.toggle-status');
        Route::get('rates/{rate}/duplicate', [RateController::class, 'duplicate'])->name('rates.duplicate');

        // Reader mobile APK: admins download; Super Admin uploads
        Route::middleware('admin')->group(function () {
            Route::get('mobile-app', [MobileAppDownloadController::class, 'show'])->name('mobile-app');
            Route::get('mobile-app/download', [MobileAppDownloadController::class, 'download'])->name('mobile-app.download');
            Route::post('mobile-app', [MobileAppDownloadController::class, 'upload'])->name('mobile-app.upload');
        });
    });
    
    // Customer Management (edit/delete - RESTRICTED)
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::post('/customers/{customer}/wallet', [CustomerController::class, 'adjustWallet'])->name('customers.wallet.adjust');
    Route::post('/customers/{customer}/disconnect', [CustomerController::class, 'disconnect'])->name('customers.disconnect');
    Route::post('/customers/{customer}/reconnect', [CustomerController::class, 'reconnect'])->name('customers.reconnect');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    
    // Guarantor Management  
    Route::resource('guarantors', GuarantorController::class);
    
    // Water Meter Management (RESTRICTED)
    // Static /meters/* paths must be registered before the resource {water_meter} routes.
    Route::get('meters/map-view', [WaterMeterController::class, 'mapView'])->name('meters.map');
    Route::get('api/check-meter-number', [WaterMeterController::class, 'checkMeterNumber'])->name('check.meter.number');
    Route::post('meters/{water_meter}/maintenance', [WaterMeterController::class, 'recordMaintenance'])->name('meters.maintenance');
    Route::get('meters/{water_meter}/qr-code', [WaterMeterController::class, 'showQRCode'])->name('meters.qr-code');
    Route::get('meters/{water_meter}/qr-code/download', [WaterMeterController::class, 'downloadQRCode'])->name('meters.qr-code.download');
    Route::post('meters/{water_meter}/qr-code/regenerate', [WaterMeterController::class, 'regenerateQrCode'])->name('meters.qr-code.regenerate');
    Route::resource('meters', WaterMeterController::class)
        ->parameters(['meters' => 'water_meter']);

    // Keep old /water-meters URLs working (bookmarks / older links).
    Route::redirect('water-meters', '/meters', 301);
    Route::get('water-meters/create', fn () => redirect()->route('meters.create', [], 301));
    Route::get('water-meters/{water_meter}/edit', fn (\App\Models\WaterMeter $water_meter) => redirect()->route('meters.edit', $water_meter, 301));
    Route::get('water-meters/{water_meter}', fn (\App\Models\WaterMeter $water_meter) => redirect()->route('meters.show', $water_meter, 301));
    
    // Bill Management (create/edit/delete - RESTRICTED)
    Route::get('/bills/create', [BillController::class, 'create'])->name('bills.create');
    Route::post('/bills/quote', [BillController::class, 'quote'])->name('bills.quote');
    Route::post('/bills', [BillController::class, 'store'])->name('bills.store');
    Route::get('/bills/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
    Route::put('/bills/{bill}', [BillController::class, 'update'])->name('bills.update');
    Route::delete('/bills/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');
    Route::post('bills/generate', [BillController::class, 'generate'])->name('bills.generate');
    Route::post('bills/other-charge', [BillController::class, 'addDivisionCharge'])->name('bills.other-charge');
    Route::post('bills/{bill}/rebill', [BillController::class, 'rebill'])->name('bills.rebill');
    Route::post('bills/{bill}/send', [BillController::class, 'send'])->name('bills.send');
    Route::post('bills/{bill}/send-sms', [BillController::class, 'sendSms'])->name('bills.send-sms');
    Route::post('bills/calculate-late-fees', [BillController::class, 'calculateLateFees'])->name('bills.late-fees');
    
    // Meter Reading Management (RESTRICTED)
    Route::get('meter-readings/edit', [MeterReadingController::class, 'editFallback'])->name('readings.edit.fallback');
    Route::resource('meter-readings', MeterReadingController::class)
        ->names('readings')
        ->parameters(['meter-readings' => 'reading']);
    Route::post('readings/{reading}/verify', [MeterReadingController::class, 'verify'])->name('readings.verify');
    Route::get('readings/bulk-entry', [MeterReadingController::class, 'bulkEntry'])->name('readings.bulk');
    Route::post('readings/bulk-store', [MeterReadingController::class, 'bulkStore'])->name('readings.bulk.store');
    Route::get('readings/initial-readings', [MeterReadingController::class, 'initialEntry'])->name('readings.initial');
    Route::post('readings/initial-readings', [MeterReadingController::class, 'initialStore'])->name('readings.initial.store');
    Route::get('readings/monthly-schedule', [MeterReadingController::class, 'monthlySchedule'])->name('readings.schedule');
    Route::get('readings/data/ajax', [MeterReadingController::class, 'getReadingsData'])->name('readings.data');
    Route::get('readings/meter-details/ajax', [MeterReadingController::class, 'getMeterDetails'])->name('readings.meter-details');
    Route::get('readings/search-meters/ajax', [MeterReadingController::class, 'searchMeters'])->name('readings.search-meters');
    
    // SMS Notifications (RESTRICTED)
    Route::get('sms-notifications/create', function () {
        return redirect()->route('sms.bulk');
    })->name('sms.create');
    Route::resource('sms-notifications', SmsNotificationController::class)
        ->names('sms')
        ->except(['create', 'edit']);
    Route::get('sms/statistics', [SmsNotificationController::class, 'statistics'])->name('sms.statistics');
    Route::get('sms/usage', [SmsUsageController::class, 'index'])->name('sms.usage');
    Route::get('sms/usage/export', [SmsUsageController::class, 'export'])->name('sms.usage.export');
    Route::get('sms/top-ups', [SmsTopUpController::class, 'index'])->name('sms.topups');
    Route::post('sms/export', [SmsNotificationController::class, 'export']);
    Route::get('sms/failed', [SmsNotificationController::class, 'failed'])->name('sms.failed');
    Route::get('sms/archive/{month}', [SmsNotificationController::class, 'downloadMonth'])->where('month', '\d{4}-\d{2}')->name('sms.archive');
    Route::post('sms/bulk-resend', [SmsNotificationController::class, 'bulkResend'])->name('sms.bulk-resend');
    Route::delete('sms/bulk-delete', [SmsNotificationController::class, 'bulkDelete'])->name('sms.bulk-delete');
    Route::post('sms/{sms_notification}/resend', [SmsNotificationController::class, 'resend'])->name('sms.resend');
    Route::post('sms/{sms_notification}/send-again', [SmsNotificationController::class, 'sendAgain'])->name('sms.send-again');
    Route::get('sms/templates', [SmsTemplateController::class, 'index'])->name('sms.templates');
    Route::put('sms/templates/{template}', [SmsTemplateController::class, 'update'])->name('sms.templates.update');
    Route::get('sms/settings', [SmsSettingsController::class, 'edit'])->name('sms.settings');
    Route::put('sms/settings', [SmsSettingsController::class, 'update'])->name('sms.settings.update');
    Route::post('sms/settings/top-up', [SmsSettingsController::class, 'topUp'])->name('sms.settings.top-up');
    Route::get('sms/export', [SmsNotificationController::class, 'export'])->name('sms.export');
    Route::get('sms/bulk', [BulkSmsController::class, 'create'])->name('sms.bulk');
    Route::post('sms/bulk', [BulkSmsController::class, 'store'])->name('sms.bulk.send');
    Route::get('sms/bulk/progress/{batchId}', [BulkSmsController::class, 'progress'])->name('sms.bulk.progress');
    Route::get('sms/bulk/progress/{batchId}/status', [BulkSmsController::class, 'progressStatus'])->name('sms.bulk.progress.status');
    Route::post('sms/due-reminders', [SmsNotificationController::class, 'sendDueReminders'])->name('sms.due-reminders');
    Route::post('sms/overdue-alerts', [SmsNotificationController::class, 'sendOverdueAlerts'])->name('sms.overdue-alerts');
    
    // Reports (RESTRICTED)
    Route::get('reports', [ReportHubController::class, 'index'])->name('reports.index');
    Route::get('reports/consumption', [DashboardController::class, 'consumptionReport'])->name('reports.consumption');
    Route::get('reports/revenue', [DashboardController::class, 'revenueReport'])->name('reports.revenue');
    Route::get('reports/overdue', [DashboardController::class, 'overdueReport'])->name('reports.overdue');
    Route::get('reports/reader-routes', [ReaderRouteReportController::class, 'index'])->name('reports.reader-routes');
    Route::get('reports/reader-statistics', [ReaderStatisticsController::class, 'index'])->name('reports.reader-statistics');
    Route::get('reports/missed-readings', [MissedReadingReportController::class, 'index'])->name('reports.missed-readings');
    Route::get('reports/office/daily-collection/export', [OfficeReportController::class, 'exportDailyCollection'])
        ->name('reports.office.daily-collection.export');
    Route::get('reports/office/collection-range/export', [OfficeReportController::class, 'exportCollectionRange'])
        ->name('reports.office.collection-range.export');
    Route::get('reports/office/{report}', [OfficeReportController::class, 'show'])->name('reports.office');
    Route::get('reports/customer-summary', [CustomerSummaryReportController::class, 'index'])->name('reports.customer-summary');
    Route::get('reports/customer-summary/pdf', [CustomerSummaryReportController::class, 'pdf'])->name('reports.customer-summary.pdf');
    Route::get('reports/customer-summary/excel', [CustomerSummaryReportController::class, 'excel'])->name('reports.customer-summary.excel');
    Route::get('reports/monthly-active', [MonthlyActiveReportController::class, 'index'])->name('reports.monthly-active');
    Route::get('reports/monthly-active/export', [MonthlyActiveReportController::class, 'export'])->name('reports.monthly-active.export');
    Route::get('reports/monthly-active/customers', [MonthlyActiveReportController::class, 'getMonthlyActiveCustomers'])->name('reports.monthly-active.customers');
    Route::get('reports/monthly-active/customers/download', [MonthlyActiveReportController::class, 'downloadMonthlyActiveCustomers'])->name('reports.monthly-active.customers.download');
    
    // Activity Logs (RESTRICTED)
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('activity-logs/export', [ActivityLogController::class, 'export'])->name('activity-logs.export');
    Route::get('activity-logs/month/{month}', [ActivityLogController::class, 'downloadMonth'])
        ->where('month', '\d{4}-\d{2}')
        ->name('activity-logs.month');
    Route::get('activity-logs/user/{user}', [ActivityLogController::class, 'userActivity'])->name('activity-logs.user');
    Route::get('activity-logs/{activity}', [ActivityLogController::class, 'show'])->name('activity-logs.show');

    // Mobile API docs � admin only
    Route::get('mobile-api', [MobileApiDocsController::class, 'index'])
        ->middleware('admin')
        ->name('mobile-api.index');
});

require __DIR__.'/auth.php';

