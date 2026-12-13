<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\StaffManagementController;
use App\Http\Controllers\AdminAuthorizationCodeController;
use App\Http\Controllers\AdminDeliveryController;
use App\Http\Controllers\AdminReplenishmentRequestController;
use App\Http\Controllers\AdminSupplierRecommendationController;

use App\Http\Controllers\Staff\DashboardController            as StaffDashboardController;
use App\Http\Controllers\Staff\ProductController              as StaffProductController;
use App\Http\Controllers\Staff\InventoryController            as StaffInventoryController;
use App\Http\Controllers\Staff\SupplierController             as StaffSupplierController;
use App\Http\Controllers\Staff\AccountController              as StaffAccountController;
use App\Http\Controllers\Staff\DeliveryController             as StaffDeliveryController;
use App\Http\Controllers\Staff\ReplenishmentRequestController as StaffReplenishmentRequestController;

use App\Http\Controllers\Procurement\DashboardController            as ProcurementDashboardController;
use App\Http\Controllers\Procurement\ProductController              as ProcurementProductController;
use App\Http\Controllers\Procurement\SupplierController             as ProcurementSupplierController;
use App\Http\Controllers\Procurement\SupplierRecommendationController as ProcurementSupplierRecommendationController;
use App\Http\Controllers\Procurement\ReportController               as ProcurementReportController;
use App\Http\Controllers\Procurement\AccountController              as ProcurementAccountController;
use App\Http\Controllers\Procurement\DeliveryController             as ProcurementDeliveryController;
use App\Http\Controllers\Procurement\ReplenishmentRequestController as ProcurementReplenishmentRequestController;

// ==============================
// LOGIN
// ==============================
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.authenticate');

// ==============================
// REGISTER
// ==============================
Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('register.store');

Route::get('/register/preview-first-admin', [AuthController::class, 'previewFirstAdmin'])
    ->name('register.preview-first-admin');

// ==============================
// LOGOUT
// ==============================
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

// ==============================
// FORGOT PASSWORD
// ==============================
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:6,1')
    ->name('password.email');

// ==============================
// RESET PASSWORD
// ==============================
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])
    ->name('password.reset');

Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:6,1')
    ->name('password.update');

// ==============================
// PUBLIC LANDING PAGE
// ==============================
Route::get('/', [LandingController::class, 'index'])
    ->name('home');

// ==============================
// ADMIN ROUTES
// ==============================
Route::middleware(['auth', 'admin'])->group(function () {

    // ADMIN DASHBOARD
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/admin/dashboard', [DashboardController::class, 'index'])
        ->name('admin.dashboard');

    // PRODUCTS CRUD
    Route::resource('products', ProductController::class);
    Route::patch('/products/{id}/restore', [ProductController::class, 'restore'])
        ->name('products.restore');

    // CATEGORIES CRUD
    Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);

    // SUPPLIERS CRUD
    Route::resource('suppliers', SupplierController::class);
    Route::patch('/suppliers/{id}/restore', [SupplierController::class, 'restore'])
        ->name('suppliers.restore');

    // SUPPLIER RECOMMENDATIONS (Admin Review, Approval & Rejection)
    Route::get('/admin/supplier-recommendations', [AdminSupplierRecommendationController::class, 'index'])
        ->name('admin.supplier-recommendations.index');

    Route::get('/admin/supplier-recommendations/{supplierRecommendation}', [AdminSupplierRecommendationController::class, 'show'])
        ->name('admin.supplier-recommendations.show');

    Route::post('/admin/supplier-recommendations/{supplierRecommendation}/approve', [AdminSupplierRecommendationController::class, 'approve'])
        ->name('admin.supplier-recommendations.approve');

    Route::post('/admin/supplier-recommendations/{supplierRecommendation}/reject', [AdminSupplierRecommendationController::class, 'reject'])
        ->name('admin.supplier-recommendations.reject');

    // INVENTORY
    Route::get('/inventory', [InventoryController::class, 'index'])
        ->name('inventory.index');

    Route::post('/inventory/stock-in', [InventoryController::class, 'stockIn'])
        ->name('inventory.stock-in');

    Route::post('/inventory/stock-out', [InventoryController::class, 'stockOut'])
        ->name('inventory.stock-out');

    Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])
        ->name('inventory.adjust');

    // SUPPLIER DELIVERY MONITORING OVERSIGHT (Admin Read-Only Oversight & Discrepancy Resolution)
    Route::get('/deliveries', [AdminDeliveryController::class, 'index'])
        ->name('admin.deliveries.index');

    Route::post('/deliveries/{delivery}/resolve-discrepancy', [AdminDeliveryController::class, 'resolveDiscrepancy'])
        ->name('admin.deliveries.resolve-discrepancy');

    // REPLENISHMENT REQUESTS (Admin Review, Approval & Rejection)
    Route::get('/admin/replenishment-requests', [AdminReplenishmentRequestController::class, 'index'])
        ->name('admin.replenishment-requests.index');

    Route::get('/admin/replenishment-requests/{replenishmentRequest}', [AdminReplenishmentRequestController::class, 'show'])
        ->name('admin.replenishment-requests.show');

    Route::post('/admin/replenishment-requests/{replenishmentRequest}/approve', [AdminReplenishmentRequestController::class, 'approve'])
        ->name('admin.replenishment-requests.approve');

    Route::post('/admin/replenishment-requests/{replenishmentRequest}/reject', [AdminReplenishmentRequestController::class, 'reject'])
        ->name('admin.replenishment-requests.reject');

    // REPORTS
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/export', [ReportController::class, 'export'])
        ->name('reports.export');

    // USER ACCOUNT MANAGEMENT (Admin only — viewing, editing, activation, password reset)
    Route::get('/admin/staff', [StaffManagementController::class, 'index'])
        ->name('admin.staff.index');

    Route::get('/admin/staff/{staff}/edit', [StaffManagementController::class, 'edit'])
        ->name('admin.staff.edit');

    Route::put('/admin/staff/{staff}', [StaffManagementController::class, 'update'])
        ->name('admin.staff.update');

    Route::patch('/admin/staff/{staff}/toggle-status', [StaffManagementController::class, 'toggleStatus'])
        ->name('admin.staff.toggle-status');

    Route::put('/admin/staff/{staff}/reset-password', [StaffManagementController::class, 'resetPassword'])
        ->name('admin.staff.reset-password');

    // ADMIN REGISTRATION AUTHORIZATION CODES
    Route::post('/admin/authorization-codes', [AdminAuthorizationCodeController::class, 'store'])
        ->name('admin.auth-codes.store');

    Route::patch('/admin/authorization-codes/{authorizationCode}/revoke', [AdminAuthorizationCodeController::class, 'revoke'])
        ->name('admin.auth-codes.revoke');

    // SETTINGS
    Route::get('/settings', [SettingController::class, 'index'])
        ->name('settings.index');

    Route::put('/settings/gym', [SettingController::class, 'updateGym'])
        ->name('settings.gym.update');

    Route::put('/settings/account', [SettingController::class, 'updateAccount'])
        ->name('settings.account.update');

    Route::put('/settings/password', [SettingController::class, 'updatePassword'])
        ->name('settings.password.update');

    Route::delete('/settings/account', [SettingController::class, 'destroyAccount'])
        ->name('settings.account.destroy');
});

// ==============================
// STAFF ROUTES
// ==============================
Route::middleware(['auth', 'staff'])
    ->prefix('staff')
    ->name('staff.')
    ->group(function () {

        // STAFF DASHBOARD
        Route::get('/dashboard', [StaffDashboardController::class, 'index'])
            ->name('dashboard');

        // STAFF PRODUCTS
        Route::get('/products', [StaffProductController::class, 'index'])
            ->name('products.index');

        Route::get('/products/{product}', [StaffProductController::class, 'show'])
            ->name('products.show');

        // STAFF INVENTORY
        Route::get('/inventory', [StaffInventoryController::class, 'index'])
            ->name('inventory.index');

        Route::post('/inventory/stock-in', [StaffInventoryController::class, 'stockIn'])
            ->name('inventory.stock-in');

        Route::post('/inventory/stock-out', [StaffInventoryController::class, 'stockOut'])
            ->name('inventory.stock-out');

        Route::post('/inventory/adjust', [StaffInventoryController::class, 'adjust'])
            ->name('inventory.adjust');

        // STAFF SUPPLIER DELIVERIES (Physical Verification & Stock-In Receipt Confirmation)
        Route::get('/deliveries', [StaffDeliveryController::class, 'index'])
            ->name('deliveries.index');

        Route::post('/deliveries/{delivery}/confirm', [StaffDeliveryController::class, 'confirm'])
            ->name('deliveries.confirm');

        // STAFF REPLENISHMENT REQUESTS (Submit & Track Own Requests)
        Route::get('/replenishment-requests', [StaffReplenishmentRequestController::class, 'index'])
            ->name('replenishment-requests.index');

        Route::get('/replenishment-requests/create', [StaffReplenishmentRequestController::class, 'create'])
            ->name('replenishment-requests.create');

        Route::post('/replenishment-requests', [StaffReplenishmentRequestController::class, 'store'])
            ->name('replenishment-requests.store');

        Route::get('/replenishment-requests/{replenishmentRequest}', [StaffReplenishmentRequestController::class, 'show'])
            ->name('replenishment-requests.show');

        // STAFF SUPPLIERS
        Route::get('/suppliers', [StaffSupplierController::class, 'index'])
            ->name('suppliers.index');

        Route::get('/suppliers/{supplier}', [StaffSupplierController::class, 'show'])
            ->name('suppliers.show');

        // STAFF ACCOUNT & SETTINGS
        Route::get('/account', [StaffAccountController::class, 'index'])
            ->name('account.index');

        Route::put('/account', [StaffAccountController::class, 'update'])
            ->name('account.update');

        Route::put('/account/password', [StaffAccountController::class, 'updatePassword'])
            ->name('account.password.update');

        Route::get('/settings', [StaffAccountController::class, 'index'])
            ->name('settings.index');

        Route::put('/settings', [StaffAccountController::class, 'update'])
            ->name('settings.update');

        Route::put('/settings/password', [StaffAccountController::class, 'updatePassword'])
            ->name('settings.password.update');

    });

// ==============================
// PROCUREMENT OFFICER ROUTES
// ==============================
Route::middleware(['auth', 'procurement'])
    ->prefix('procurement')
    ->name('procurement.')
    ->group(function () {

        // PROCUREMENT DASHBOARD
        Route::get('/dashboard', [ProcurementDashboardController::class, 'index'])
            ->name('dashboard');

        // PRODUCTS (READ-ONLY)
        Route::get('/products', [ProcurementProductController::class, 'index'])
            ->name('products.index');

        Route::get('/products/{product}', [ProcurementProductController::class, 'show'])
            ->name('products.show');

        // SUPPLIERS (VIEW & CONTACT/COORDINATION EDIT ONLY — CREATION/IDENTITY/ARCHIVE/RESTORE ARE ADMIN-ONLY)
        Route::get('/suppliers', [ProcurementSupplierController::class, 'index'])
            ->name('suppliers.index');

        Route::get('/suppliers/create', [ProcurementSupplierController::class, 'create'])
            ->name('suppliers.create');

        Route::post('/suppliers', [ProcurementSupplierController::class, 'store'])
            ->name('suppliers.store');

        Route::get('/suppliers/{supplier}', [ProcurementSupplierController::class, 'show'])
            ->name('suppliers.show');

        Route::get('/suppliers/{supplier}/edit', [ProcurementSupplierController::class, 'edit'])
            ->name('suppliers.edit');

        Route::put('/suppliers/{supplier}', [ProcurementSupplierController::class, 'update'])
            ->name('suppliers.update');

        // SUPPLIER RECOMMENDATIONS (Submit New Supplier Proposals for Admin Review)
        Route::get('/supplier-recommendations', [ProcurementSupplierRecommendationController::class, 'index'])
            ->name('supplier-recommendations.index');

        Route::get('/supplier-recommendations/create', [ProcurementSupplierRecommendationController::class, 'create'])
            ->name('supplier-recommendations.create');

        Route::post('/supplier-recommendations', [ProcurementSupplierRecommendationController::class, 'store'])
            ->name('supplier-recommendations.store');

        // REPLENISHMENT REQUESTS (Procurement Proposal Preparation & Approved Delivery Coordination)
        Route::get('/replenishment-requests', [ProcurementReplenishmentRequestController::class, 'index'])
            ->name('replenishment-requests.index');

        Route::get('/replenishment-requests/{replenishmentRequest}', [ProcurementReplenishmentRequestController::class, 'show'])
            ->name('replenishment-requests.show');

        Route::post('/replenishment-requests/{replenishmentRequest}/prepare', [ProcurementReplenishmentRequestController::class, 'prepare'])
            ->name('replenishment-requests.prepare');

        // SUPPLIER DELIVERY MONITORING (Coordination & Tracking — Cannot Confirm Stock-In)
        Route::get('/deliveries', [ProcurementDeliveryController::class, 'index'])
            ->name('deliveries.index');

        Route::get('/deliveries/create', [ProcurementDeliveryController::class, 'create'])
            ->name('deliveries.create');

        Route::post('/deliveries', [ProcurementDeliveryController::class, 'store'])
            ->name('deliveries.store');

        Route::get('/deliveries/{delivery}/edit', [ProcurementDeliveryController::class, 'edit'])
            ->name('deliveries.edit');

        Route::put('/deliveries/{delivery}', [ProcurementDeliveryController::class, 'update'])
            ->name('deliveries.update');

        // INVENTORY REPORTS (READ-ONLY + CSV EXPORT)
        Route::get('/reports', [ProcurementReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/export', [ProcurementReportController::class, 'export'])
            ->name('reports.export');

        // OWN ACCOUNT & SETTINGS
        Route::get('/account', [ProcurementAccountController::class, 'index'])
            ->name('account.index');

        Route::put('/account', [ProcurementAccountController::class, 'update'])
            ->name('account.update');

        Route::put('/account/password', [ProcurementAccountController::class, 'updatePassword'])
            ->name('account.password.update');

        Route::get('/settings', [ProcurementAccountController::class, 'index'])
            ->name('settings.index');

        Route::put('/settings', [ProcurementAccountController::class, 'update'])
            ->name('settings.update');

        Route::put('/settings/password', [ProcurementAccountController::class, 'updatePassword'])
            ->name('settings.password.update');

    });
