<?php

use App\Http\Controllers\AdminLeaveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

// ============================================================
// 0. BOOTSTRAP (jalur cadangan isi akun demo awal tanpa terminal/SSH)
// ============================================================
Route::get('/system/bootstrap/{token}', [SystemController::class, 'bootstrapAdmin'])
    ->withoutMiddleware('web')
    ->name('system.bootstrap');

// ============================================================
// 1. GUEST ROUTES (Login terpadu untuk Super Admin, Admin, Pegawai)
// ============================================================
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
});

// ============================================================
// 2. AUTHENTICATED BASE ROUTES
// ============================================================
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ========================================================
    // AREA B: EMPLOYEE PORTAL (Khusus Pegawai / Mobile-First)
    // ========================================================
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/', fn () => redirect()->route('portal.dashboard'));
        Route::get('/dashboard', [EmployeePortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/kalender', [EmployeePortalController::class, 'kalender'])->name('kalender');
        Route::get('/cuti/ajukan', [EmployeePortalController::class, 'createLeave'])->name('cuti.ajukan');
        Route::post('/cuti/ajukan', [EmployeePortalController::class, 'storeLeave'])->name('cuti.store');
        Route::get('/cuti/riwayat', [EmployeePortalController::class, 'riwayat'])->name('cuti.riwayat');
        Route::post('/cuti/{id}/batal', [EmployeePortalController::class, 'cancelLeave'])->name('cuti.batal');
        Route::get('/cuti/{id}/formulir', [EmployeePortalController::class, 'downloadFormulir'])->whereNumber('id')->name('cuti.formulir');
        Route::get('/profil', [EmployeePortalController::class, 'profile'])->name('profil');
        Route::put('/profil', [EmployeePortalController::class, 'updateProfile'])->name('profil.update');
        Route::post('/profil/foto', [EmployeePortalController::class, 'updatePhoto'])->name('profil.foto');
        Route::delete('/profil/foto', [EmployeePortalController::class, 'deletePhoto'])->name('profil.foto.hapus');
    });

    // Backward compatibility aliases
    Route::get('/pegawai/dashboard', [DashboardController::class, 'pegawaiDashboard'])->name('pegawai.dashboard');
    Route::get('/cuti/ajukan', fn () => redirect()->route('portal.cuti.ajukan'))->name('cuti.ajukan');
    Route::post('/cuti/ajukan', [EmployeePortalController::class, 'storeLeave'])->name('cuti.store');
    Route::get('/cuti/riwayat', fn () => redirect()->route('portal.cuti.riwayat'))->name('cuti.riwayat');
    Route::post('/cuti/{id}/batal', [EmployeePortalController::class, 'cancelLeave'])->name('cuti.batal');

    // Internal Bank Calendar & Events API (for Admin/Super Admin in Internal Layout)
    Route::middleware('role:admin1,superadmin')->group(function () {
        Route::get('/kalender', [CalendarController::class, 'index'])->name('kalender.index');
        Route::get('/api/calendar/events', [CalendarController::class, 'apiEvents'])->name('api.calendar.events');
    });

    // ========================================================
    // AREA A: INTERNAL BANK (Admin 1 & Super Admin)
    // ========================================================
    Route::middleware('role:admin1,superadmin')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'adminDashboard'])->name('admin.dashboard');
        Route::get('/admin/verifikasi', [AdminLeaveController::class, 'index'])->name('admin.verifikasi');
        Route::post('/admin/verifikasi/{id}/setujui', [AdminLeaveController::class, 'approve'])->name('admin.verifikasi.setujui');
        Route::post('/admin/verifikasi/{id}/tolak', [AdminLeaveController::class, 'reject'])->name('admin.verifikasi.tolak');
        Route::get('/admin/pegawai', [AdminLeaveController::class, 'employees'])->name('admin.pegawai');
        Route::get('/admin/laporan', [SuperAdminController::class, 'reports'])->name('admin.laporan');
    });

    // ========================================================
    // AREA A: SUPER ADMIN ONLY (Kelola Akun, Role, Konfigurasi)
    // ========================================================
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/superadmin/users', [SuperAdminController::class, 'users'])->name('superadmin.users');
        Route::post('/superadmin/users', [SuperAdminController::class, 'createUser'])->name('superadmin.users.store');
        Route::put('/superadmin/users/{id}', [SuperAdminController::class, 'updateUser'])->name('superadmin.users.update');
        Route::delete('/superadmin/users/{id}', [SuperAdminController::class, 'deleteUser'])->name('superadmin.users.delete');
        Route::post('/superadmin/users/{id}/reset-password', [SuperAdminController::class, 'resetPassword'])->name('superadmin.users.reset_password');
        Route::post('/superadmin/users/import', [SuperAdminController::class, 'importUsers'])->name('superadmin.users.import');
        Route::get('/superadmin/users/import/template', [SuperAdminController::class, 'downloadImportTemplate'])->name('superadmin.users.import_template');

        Route::get('/superadmin/laporan', [SuperAdminController::class, 'reports'])->name('superadmin.laporan');
        Route::get('/superadmin/laporan/export-pdf', [SuperAdminController::class, 'exportReportPdf'])->name('superadmin.laporan.pdf');
        Route::get('/superadmin/laporan/export-csv', [SuperAdminController::class, 'exportReportCsv'])->name('superadmin.laporan.csv');

        Route::get('/superadmin/konfigurasi', [SuperAdminController::class, 'systemConfig'])->name('superadmin.konfigurasi');
        Route::post('/superadmin/konfigurasi', [SuperAdminController::class, 'saveSystemConfig'])->name('superadmin.konfigurasi.save');
        Route::post('/superadmin/konfigurasi/hari-libur', [SuperAdminController::class, 'saveHariLibur'])->name('superadmin.konfigurasi.hari_libur');
        Route::post('/superadmin/konfigurasi/test-sheets', [SuperAdminController::class, 'testGoogleSheets'])->name('superadmin.konfigurasi.test_sheets');
        Route::post('/superadmin/konfigurasi/sync-sheets', [SuperAdminController::class, 'syncGoogleSheets'])->name('superadmin.konfigurasi.sync_sheets');
        Route::get('/superadmin/konfigurasi/download-csv/{sheet}', [SuperAdminController::class, 'downloadSheetCsv'])->name('superadmin.konfigurasi.download_csv');
    });
});
