<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\SsoCallbackController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HppController;
use App\Http\Controllers\OperationalExpenseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductHppController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestockController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'redirectToPortal'])->name('login');
    Route::post('/login', [AuthController::class, 'redirectToPortal'])->name('login.post')->middleware("throttle:10,1");
});

// Callback dari Portal SSO (Oremus SSO) — publik, tanpa middleware guest/auth,
// karena user belum tentu dalam kondisi login saat tiba di sini.
Route::get('/sso/callback', [SsoCallbackController::class, 'callback'])->name('sso.callback');

// Authenticated Application Routes
Route::middleware(['auth', 'remember'])->group(function () {
    /* HOMEPAGE */
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/me', [AuthController::class, 'me'])->name('me');


    // Master Data: Komponen HPP
    Route::resource('hpp', HppController::class)->middleware('user.access:hpp');

    // Master Data: Satuan / Unit
    Route::resource('units', UnitController::class)->middleware('user.access:units');

    // Master Data: Produk & Komposisi HPP
    Route::post('products/calculate-hpp', [ProductController::class, 'calculateHpp'])
        ->name('products.calculate_hpp')
        ->middleware('user.access:products,index');
    Route::get('products/{product}/components', [ProductHppController::class, 'index'])
        ->name('products.components.index')
        ->middleware('user.access:products,show');
    Route::post('products/{product}/components', [ProductHppController::class, 'store'])
        ->name('products.components.store')
        ->middleware('user.access:products,edit');
    Route::resource('products', ProductController::class)->middleware('user.access:products');

    // Master Data: Users & Hak Akses
    Route::get('users/settings/{user}/profile', [UserController::class, 'show'])
        ->name('users.show')
        ->middleware('user.access:users,show');
    Route::get('users/settings/{user}/access', [UserAccessController::class, 'show'])
        ->name('users.access.show')
        ->middleware('user.access:users,show');
    Route::put('users/settings/{user}/access', [UserAccessController::class, 'update'])
        ->name('users.access.update')
        ->middleware('user.access:users,edit');
    Route::resource('users', UserController::class, [
        'parameters' => ['users' => 'user']
    ])->middleware('user.access:users');

    // Transaksi: Restock
    Route::post('restock/{restock}/rollback', [RestockController::class, 'rollback'])
        ->name('restock.rollback')
        ->middleware('user.access:restock,edit');
    Route::patch('restock/{restock}/status', [RestockController::class, 'updateStatus'])
        ->name('restock.update_status')
        ->middleware('user.access:restock,edit');
    Route::resource('restock', RestockController::class)->middleware('user.access:restock');

    // Transaksi: Operasional (Pengeluaran Operasional)
    Route::resource('operational-expenses', OperationalExpenseController::class)
        ->middleware('user.access:operational_expenses');

    // Transaksi & Audit: Stock Opname
    Route::post('stock-opname/{stock_opname}/rollback', [StockOpnameController::class, 'rollback'])
        ->name('stock-opname.rollback')
        ->middleware('user.access:stock_opname,edit');
    Route::patch('stock-opname/{stock_opname}/status', [StockOpnameController::class, 'updateStatus'])
        ->name('stock-opname.update_status')
        ->middleware('user.access:stock_opname,edit');
    Route::resource('stock-opname', StockOpnameController::class, [
        'parameters' => ['stock-opname' => 'stockOpname']
    ])->middleware('user.access:stock_opname');

    // Transaksi & Monitoring: Laporan Penjualan & Margin
    Route::get('/reports/check-date', [ReportController::class, 'checkDate'])
        ->name('reports.check_date');
    Route::get('reports/summary', [ReportController::class, 'summary'])
        ->name('reports.summary')
        ->middleware('user.access:reports,index');
    Route::get('reports/salary-calculator', [ReportController::class, 'salaryCalculator'])
        ->name('reports.salary_calculator')
        ->middleware('user.access:reports,index');
    Route::resource('reports', ReportController::class)->middleware('user.access:reports');

    // Activity Logs
    Route::get('activity-logs', [ActivityLogController::class, 'index'])
        ->name('activity_logs.index')
        ->middleware('user.access:activity_logs,index');
    Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show'])
        ->name('activity_logs.show')
        ->middleware('user.access:activity_logs,show');

    // Salary Calculation Submission Route
    Route::post('reports/salary-calculator', [ReportController::class, 'storeSalaryCalculation'])
        ->name('reports.salary_calculator.store');
});
