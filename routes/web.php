<?php

use App\Http\Controllers\KasController;
use Illuminate\Support\Facades\Route;

Route::get('/', [KasController::class, 'showAuth'])->name('home');
Route::get('login', [KasController::class, 'showAuth'])->name('login');
Route::post('login', [KasController::class, 'login'])->name('login.attempt');

Route::middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('dashboard/manage', [KasController::class, 'manageUsers'])->name('dashboard.manage');
    Route::post('dashboard/manage', [KasController::class, 'storeAdmin'])->name('dashboard.manage.store');
    Route::patch('dashboard/manage/{admin}/password', [KasController::class, 'resetAdminPassword'])->name('dashboard.manage.password');
    Route::delete('dashboard/manage/{admin}', [KasController::class, 'destroyAdmin'])->name('dashboard.manage.destroy');
    Route::get('dashboard/audit', [KasController::class, 'auditLog'])->name('dashboard.audit');
    Route::post('dashboard/audit/{transaction}/restore', [KasController::class, 'restoreTransaction'])->name('dashboard.audit.restore');

    Route::get('settings', [KasController::class, 'settings'])->name('settings');
    Route::put('settings', [KasController::class, 'updateSettings'])->name('settings.update');
});

Route::middleware(['auth', 'role:superadmin|admin'])->group(function () {
    Route::get('/dashboard', [KasController::class, 'dashboard'])->name('dashboard');

    Route::get('profile', [KasController::class, 'profile'])->name('profile');
    Route::put('profile', [KasController::class, 'updateProfile'])->name('profile.update');
    Route::post('logout', [KasController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('transaksi', [KasController::class, 'transactions'])->name('transaksi');
    Route::get('transaksi/{transaction}/bukti', [KasController::class, 'transactionProof'])->name('transaksi.bukti');
    Route::post('transaksi', [KasController::class, 'storeTransaction'])->name('transaksi.store');
    Route::put('transaksi/{transaction}', [KasController::class, 'updateTransaction'])->name('transaksi.update');
    Route::delete('transaksi', [KasController::class, 'destroyTransactions'])->name('transaksi.destroy');
    Route::get('transaksi/create', [KasController::class, 'createTransaction'])->name('transaksi.create');

    Route::get('proyek', [KasController::class, 'projects'])->name('proyek');
    Route::post('proyek', [KasController::class, 'storeProject'])->name('proyek.store');
    Route::put('proyek/{project}', [KasController::class, 'updateProject'])->name('proyek.update');
    Route::delete('proyek', [KasController::class, 'destroyProjects'])->name('proyek.destroy');

    Route::get('laporan', [KasController::class, 'reports'])->name('laporan');
    Route::get('laporan/export-excel', [KasController::class, 'exportExcel'])->name('laporan.export-excel');
    Route::get('laporan/export-pdf', [KasController::class, 'exportPdf'])->name('laporan.export-pdf');

    Route::get('search', [KasController::class, 'search'])->name('search');
});
