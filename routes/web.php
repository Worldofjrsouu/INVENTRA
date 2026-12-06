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

use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\ProductController    as StaffProductController;
use App\Http\Controllers\Staff\InventoryController  as StaffInventoryController;
use App\Http\Controllers\Staff\SupplierController   as StaffSupplierController;
use App\Http\Controllers\Staff\AccountController    as StaffAccountController;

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

    // CATEGORIES CRUD
    Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);

    // SUPPLIERS CRUD
    Route::resource('suppliers', SupplierController::class);
    Route::patch('/suppliers/{id}/restore', [SupplierController::class, 'restore'])
        ->name('suppliers.restore');

    // INVENTORY
    Route::get('/inventory', [InventoryController::class, 'index'])
        ->name('inventory.index');

    Route::post('/inventory/stock-in', [InventoryController::class, 'stockIn'])
        ->name('inventory.stock-in');

    Route::post('/inventory/stock-out', [InventoryController::class, 'stockOut'])
        ->name('inventory.stock-out');

    Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])
        ->name('inventory.adjust');

    // OBSOLETE SALES ROUTES (Redirected to Inventory Management)
    Route::redirect('/sales', '/inventory');
    Route::redirect('/sales/{any}', '/inventory')->where('any', '.*');

    // REPORTS
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/export', [ReportController::class, 'export'])
        ->name('reports.export');

    // STAFF MANAGEMENT (Admin only)
    Route::get('/admin/staff', [StaffManagementController::class, 'index'])
        ->name('admin.staff.index');

    Route::get('/admin/staff/create', [StaffManagementController::class, 'create'])
        ->name('admin.staff.create');

    Route::post('/admin/staff', [StaffManagementController::class, 'store'])
        ->name('admin.staff.store');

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

        // OBSOLETE STAFF SALES ROUTES (Redirected to Staff Inventory Management)
        Route::redirect('/sales', '/staff/inventory');
        Route::redirect('/sales/{any}', '/staff/inventory')->where('any', '.*');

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
