<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BusinessUnitController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// 1. Root Redirect Route
Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// 2. Authentication Routes (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.post');
});

// 3. Authenticated Routes (Protected by auth and active status)
Route::middleware(['auth', 'active'])->group(function () {
    
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile & Change Password (Self management)
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ==========================================
    // Transaksi Keuangan
    // ==========================================
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('/print-index', [TransactionController::class, 'printIndex'])->name('print-index');
        Route::get('/corrections', [TransactionController::class, 'corrections'])->name('corrections');

        // CRUD Transaksi (Hanya Super Admin & Bendahara)
        Route::middleware(['role_or_permission:super-admin|create transactions'])->group(function () {
            Route::get('/create-income', [TransactionController::class, 'createIncome'])->name('create-income');
            Route::post('/income', [TransactionController::class, 'storeIncome'])->name('store-income');
            Route::get('/create-expense', [TransactionController::class, 'createExpense'])->name('create-expense');
            Route::post('/expense', [TransactionController::class, 'storeExpense'])->name('store-expense');
            
            // Koreksi
            Route::get('/{transaction}/correct', [TransactionController::class, 'showCorrect'])->name('correct');
            Route::post('/{transaction}/correct', [TransactionController::class, 'storeCorrect'])->name('correct.post');
        });

        // Detail Transaksi & Private Attachment Stream (Semua Role Terdaftar)
        Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
        Route::get('/{transaction}/print', [TransactionController::class, 'print'])->name('print');
        Route::get('/{transaction}/attachment/{attachment}', [TransactionController::class, 'streamAttachment'])->name('attachment.stream');
    });

    // ==========================================
    // Master Data
    // ==========================================

    // Unit Usaha
    Route::prefix('business-units')->name('business-units.')->group(function () {
        Route::get('/', [BusinessUnitController::class, 'index'])->name('index');
        Route::middleware(['role:super-admin'])->group(function () {
            Route::post('/', [BusinessUnitController::class, 'store'])->name('store');
            Route::put('/{business_unit}', [BusinessUnitController::class, 'update'])->name('update');
            Route::delete('/{business_unit}', [BusinessUnitController::class, 'destroy'])->name('destroy');
        });
    });

    // Kategori Transaksi
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::middleware(['role:super-admin'])->group(function () {
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
        });
    });

    // Daftar Aset
    Route::prefix('assets')->name('assets.')->group(function () {
        Route::get('/', [AssetController::class, 'index'])->name('index');
        Route::middleware(['role_or_permission:super-admin|manage assets'])->group(function () {
            Route::post('/', [AssetController::class, 'store'])->name('store');
            Route::put('/{asset}', [AssetController::class, 'update'])->name('update');
            Route::delete('/{asset}', [AssetController::class, 'destroy'])->name('destroy');
        });
    });

    // Saldo Neraca
    Route::prefix('balances')->name('balances.')->group(function () {
        Route::get('/', [BalanceController::class, 'index'])->name('index');
        Route::middleware(['role_or_permission:super-admin|manage balances'])->group(function () {
            Route::put('/{balance}', [BalanceController::class, 'update'])->name('update');
            Route::post('/{balance}/sync', [BalanceController::class, 'syncFromPreviousYear'])->name('sync');
        });
    });

    // ==========================================
    // Laporan Keuangan
    // ==========================================
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/cash-book', [ReportController::class, 'cashBook'])->name('cash-book');
        Route::get('/monthly-recap', [ReportController::class, 'monthlyRecap'])->name('monthly-recap');
        Route::get('/yearly-recap', [ReportController::class, 'yearlyRecap'])->name('yearly-recap');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/cash-flow', [ReportController::class, 'cashFlow'])->name('cash-flow');
        Route::get('/balance-sheet', [ReportController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/assets-list', [ReportController::class, 'assetsList'])->name('assets-list');
        Route::get('/corrections-list', [ReportController::class, 'correctionsList'])->name('corrections-list');
    });

    // ==========================================
    // Pengaturan & Sistem (Super Admin Only)
    // ==========================================
    Route::prefix('settings')->name('settings.')->middleware(['role:super-admin'])->group(function () {
        Route::get('/bumdes', [SettingsController::class, 'bumdes'])->name('bumdes');
        Route::put('/bumdes', [SettingsController::class, 'updateBumdes'])->name('bumdes.update');

        // Pengguna
        Route::get('/users', [SettingsController::class, 'users'])->name('users');
        Route::post('/users', [SettingsController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [SettingsController::class, 'updateUser'])->name('users.update');
        Route::put('/users/{user}/toggle-status', [SettingsController::class, 'toggleUserStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/reset-password', [SettingsController::class, 'resetUserPassword'])->name('users.reset-password');

        // Tahun Buku
        Route::get('/fiscal-years', [SettingsController::class, 'fiscalYears'])->name('fiscal-years');
        Route::post('/fiscal-years', [SettingsController::class, 'storeFiscalYear'])->name('fiscal-years.store');
        Route::post('/fiscal-years/{fiscal_year}/close', [SettingsController::class, 'closeFiscalYear'])->name('fiscal-years.close');
        Route::post('/fiscal-years/{fiscal_year}/reopen', [SettingsController::class, 'reopenFiscalYear'])->name('fiscal-years.reopen');
    });

    // ==========================================
    // Audit Log (Super Admin & Direktur Only)
    // ==========================================
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index')
        ->middleware(['role_or_permission:super-admin|view audit logs']);
});
