<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceAnalysisController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\KosController;
use App\Http\Controllers\PaymentAccountController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrepaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationCodeController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SystemDateController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| MULTI-KOS: seluruh data opasional (rooms, tenants, rentals, invoices,
| payments, incomes, expenses) otomatis ter-scope ke KOS yang sedang aktif
| via trait BelongsToKos + KosContext::kosId(). Owner bisa pindah kos lewat
| switcher (soft state sesi) — lihat Resources/Views/layouts/partials/_kos-switcher.
|
| Role:
|   owner  -> akses penuh seluruh modul + kelola kos & user & kode registrasi
|   admin  -> kelola operasional: rooms/tenants/rentals/invoices/payments
|             (TIDAK: incomes, expenses, reports, users, kos, payment-accounts)
|   tenant -> hanya data miliknya sendiri: rooms (view), rentals, payments,
|             invoices (view). (TIDAK membuat/merubah data milik owner)
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// ===== Auth =====
// Pendaftaran bisa diakses oleh tamu ATAU user yang sudah login (fitur multi-akun).
Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('register', [RegisteredUserController::class, 'store']);
Route::get('register/kode', [RegisteredUserController::class, 'activate'])->name('register.code');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

// ===== Multi-akun: beberapa user login dalam satu browser tanpa logout =====
Route::get('auth/pilih-akun', [AuthenticatedSessionController::class, 'choose'])
    ->middleware('guest')->name('switcher.landing');

Route::post('auth/ganti-akun', [AuthenticatedSessionController::class, 'switchAccount'])
    ->name('switcher.switch');

Route::middleware('auth')->group(function () {
    Route::get('auth/tambah-akun', [AuthenticatedSessionController::class, 'create'])->name('switcher.add');
    Route::post('auth/tambah-akun', [AuthenticatedSessionController::class, 'store'])->name('switcher.add.store');
    Route::delete('auth/akun/{userId}', [AuthenticatedSessionController::class, 'removeAccount'])->name('switcher.remove');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'menu.access:dashboard'])->name('dashboard');

// ===== Semua role terautentikasi: data yang boleh dilihat =====
// (tidak perlu role gate — controller yg menscope milik sendiri utk tenant)
Route::middleware(['auth'])->group(function () {
    // Kamar
    Route::get('/rooms', [RoomController::class, 'index'])->middleware('menu.access:rooms')->name('rooms.index');
    Route::get('/rooms/{id}', [RoomController::class, 'show'])->whereNumber('id')->middleware('menu.access:rooms')->name('rooms.show');

    // Penyewa
    Route::get('/tenants', [TenantController::class, 'index'])->middleware('menu.access:tenants')->name('tenants.index');
    Route::get('/tenants/{id}', [TenantController::class, 'show'])->whereNumber('id')->middleware('menu.access:tenants')->name('tenants.show');

    // Sewa
    Route::get('/rentals', [RentalController::class, 'index'])->middleware('menu.access:rentals')->name('rentals.index');
    Route::get('/rentals/{id}', [RentalController::class, 'show'])->whereNumber('id')->middleware('menu.access:rentals')->name('rentals.show');

    // Pembayaran
    Route::get('/payments', [PaymentController::class, 'index'])->middleware('menu.access:payments')->name('payments.index');
    Route::get('/payments/{id}', [PaymentController::class, 'show'])->whereNumber('id')->middleware('menu.access:payments')->name('payments.show');

    // Profil & password
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/kos', [ProfileController::class, 'updateKos'])->name('profile.kos.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Pengaturan pribadi — hak akses menu milik user sendiri (semua role)
    Route::get('/settings/my-access', [UserAccessController::class, 'my'])->name('my-access');

    // Uji coba tanggal sistem — HANYA owner & admin yang bisa membuka & mengubah
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/settings/system-date', [SystemDateController::class, 'edit'])->name('system-date.edit');
        Route::post('/settings/system-date', [SystemDateController::class, 'update'])->name('system-date.update');
        Route::delete('/settings/system-date', [SystemDateController::class, 'destroy'])->name('system-date.destroy');
    });
});

// ===== OWNER + ADMIN + TENANT: invoice (akses sesuai menu) =====
Route::middleware(['role:owner,admin,tenant', 'menu.access:invoices'])->group(function () {
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->whereNumber('id')->name('invoices.show');
});

// ===== OWNER + ADMIN: kelola kamar, tenant, sewa, pembayaran, invoice, keuangan (kos tetap OWNER) =====
Route::middleware(['auth', 'role:owner,admin'])->group(function () {
    // Multi-kos — OWNER SAJA
    Route::resource('kos', KosController::class)->middleware('role:owner');
    Route::post('/kos/{id}/switch', [KosController::class, 'switchKos'])->middleware('role:owner')->name('kos.switch');

    // Kamar — CRUD penuh oleh OWNER saja
    Route::get('/rooms/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::get('/rooms/{id}/edit', [RoomController::class, 'edit'])->whereNumber('id')->name('rooms.edit');
    Route::put('/rooms/{id}', [RoomController::class, 'update'])->whereNumber('id')->name('rooms.update');
    Route::delete('/rooms/{id}', [RoomController::class, 'destroy'])->whereNumber('id')->name('rooms.destroy');

    // Tenant — hapus oleh OWNER
    Route::delete('/tenants/{id}', [TenantController::class, 'destroy'])->whereNumber('id')->name('tenants.destroy');

    // Sewa — kelola status/rent
    Route::get('/rentals/{id}/edit', [RentalController::class, 'edit'])->whereNumber('id')->name('rentals.edit');
    Route::put('/rentals/{id}', [RentalController::class, 'update'])->whereNumber('id')->name('rentals.update');
    Route::delete('/rentals/{id}', [RentalController::class, 'destroy'])->whereNumber('id')->name('rentals.destroy');

    // Pembayaran — verifikasi/reject/edit
    Route::get('/payments/{id}/edit', [PaymentController::class, 'edit'])->whereNumber('id')->name('payments.edit');
    Route::put('/payments/{id}', [PaymentController::class, 'update'])->whereNumber('id')->name('payments.update');
    Route::post('/payments/{id}/verify', [PaymentController::class, 'verify'])->whereNumber('id')->name('payments.verify');
    Route::post('/payments/{id}/reject', [PaymentController::class, 'reject'])->whereNumber('id')->name('payments.reject');

    // Invoice — kelola penuh (owner)
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::put('/invoices/{id}', [InvoiceController::class, 'update'])->whereNumber('id')->name('invoices.update');
    Route::delete('/invoices/{id}', [InvoiceController::class, 'destroy'])->whereNumber('id')->name('invoices.destroy');
    Route::patch('/invoices/{id}/status', [InvoiceController::class, 'updateStatus'])->whereNumber('id')->name('invoices.status');

    // Keuangan & laporan — OWNER
    Route::get('/incomes', [IncomeController::class, 'index'])->middleware('menu.access:incomes')->name('incomes.index');
    Route::get('/incomes/create', [IncomeController::class, 'create'])->middleware('menu.access:incomes')->name('incomes.create');
    Route::post('/incomes', [IncomeController::class, 'store'])->name('incomes.store');
    Route::get('/incomes/{id}', [IncomeController::class, 'show'])->whereNumber('id')->middleware('menu.access:incomes')->name('incomes.show');

    Route::get('/expenses', [ExpenseController::class, 'index'])->middleware('menu.access:expenses')->name('expenses.index');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->middleware('menu.access:expenses')->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{id}', [ExpenseController::class, 'show'])->whereNumber('id')->middleware('menu.access:expenses')->name('expenses.show');

    // Analisis keuangan - OWNER (pemasukan, pengeluaran, laba bersih & rekomendasi)
    Route::get('/finance-analysis', [FinanceAnalysisController::class, 'index'])
        ->middleware(['role:owner', 'menu.access:finance-analysis'])
        ->name('finance-analysis.index');

    Route::get('/reports/rooms', [ReportController::class, 'roomsReport'])->middleware('menu.access:reports')->name('reports.rooms');
    Route::get('/reports/payments', [ReportController::class, 'paymentsReport'])->middleware('menu.access:reports')->name('reports.payments');
    Route::get('/reports/tenants', [ReportController::class, 'tenantsReport'])->middleware('menu.access:reports')->name('reports.tenants');
    Route::get('/reports/finance', [ReportController::class, 'financeReport'])->middleware('menu.access:reports')->name('reports.finance');

    // Akun pembayaran
    Route::get('/payment-accounts', [PaymentAccountController::class, 'index'])->middleware('menu.access:payment-accounts')->name('payment-accounts.index');
    Route::get('/payment-accounts/create', [PaymentAccountController::class, 'create'])->name('payment-accounts.create');
    Route::post('/payment-accounts', [PaymentAccountController::class, 'store'])->name('payment-accounts.store');
    Route::get('/payment-accounts/{id}', [PaymentAccountController::class, 'show'])->whereNumber('id')->name('payment-accounts.show');
    Route::get('/payment-accounts/{id}/edit', [PaymentAccountController::class, 'edit'])->whereNumber('id')->name('payment-accounts.edit');
    Route::put('/payment-accounts/{id}', [PaymentAccountController::class, 'update'])->whereNumber('id')->name('payment-accounts.update');
    Route::delete('/payment-accounts/{id}', [PaymentAccountController::class, 'destroy'])->whereNumber('id')->name('payment-accounts.destroy');
});

// Kode Unik Registrasi + daftar user — OWNER & PROGRAMMER (menu teknis)
Route::middleware(['auth', 'role:owner,admin,programmer'])->group(function () {
    // Users & kode registrasi
    Route::get('/users', [UserController::class, 'index'])->middleware('menu.access:users')->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->name('users.edit');
    Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id')->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');

    Route::get('/users/{user}/access', [UserAccessController::class, 'edit'])->middleware('menu.access:users')->name('users.access.edit');
    Route::put('/users/{user}/access', [UserAccessController::class, 'update'])->middleware('menu.access:users')->name('users.access.update');

    Route::get('/registration-codes', [RegistrationCodeController::class, 'index'])->middleware('menu.access:registration-codes')->name('registration-codes.index');
    Route::get('/registration-codes/create', [RegistrationCodeController::class, 'create'])->name('registration-codes.create');
    Route::post('/registration-codes', [RegistrationCodeController::class, 'store'])->name('registration-codes.store');
    Route::post('/registration-codes/{id}/send', [RegistrationCodeController::class, 'send'])->whereNumber('id')->name('registration-codes.send');
    Route::delete('/registration-codes/{code}', [RegistrationCodeController::class, 'destroy'])->name('registration-codes.destroy');
});

// ===== OWNER: kelola akun Admin & Penyewa untuk kos miliknya (privasi antar owner) =====
Route::middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/owner-accounts', [\App\Http\Controllers\OwnerAccountController::class, 'index'])->name('owner-accounts.index');
    Route::get('/owner-accounts/create', [\App\Http\Controllers\OwnerAccountController::class, 'create'])->name('owner-accounts.create');
    Route::post('/owner-accounts', [\App\Http\Controllers\OwnerAccountController::class, 'store'])->name('owner-accounts.store');
    Route::get('/owner-accounts/{id}/edit', [\App\Http\Controllers\OwnerAccountController::class, 'edit'])->whereNumber('id')->name('owner-accounts.edit');
    Route::put('/owner-accounts/{id}', [\App\Http\Controllers\OwnerAccountController::class, 'update'])->whereNumber('id')->name('owner-accounts.update');
    Route::delete('/owner-accounts/{id}', [\App\Http\Controllers\OwnerAccountController::class, 'destroy'])->whereNumber('id')->name('owner-accounts.destroy');
});
// ===== SEWA, PEMBAYARAN & DATA PENGHUNI — buat/isi oleh owner, admin, tenant =====
// Rute sengaja HANYA satu grup (tanpa duplikat URI). Di Laravel RouteCollection
// menyimpan rute per-URI, sehingga definisi terakhir menimpa yang pertama —
// duplikat sempat membuat owner/admin ikut terkena middleware role:tenant (403).
// Controller (Rental/Tenant/Payment) membedakan perilaku berdasarkan role:
// tenant → data milik sendiri; owner/admin → kelola.
Route::middleware(['auth', 'role:owner,admin,tenant'])->group(function () {
    // Sewa
    Route::get('/rentals/create', [RentalController::class, 'create'])->name('rentals.create');
    Route::post('/rentals', [RentalController::class, 'store'])->name('rentals.store');

    // Pembayaran (owner/admin input; tenant bayar invoice sendiri)
    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    // Bayar sewa di muka (owner/admin: sewa di kos aktif; tenant: sewa sendiri)
    Route::get('/prepayments/create', [PrepaymentController::class, 'create'])->name('prepayments.create');
    Route::post('/prepayments', [PrepaymentController::class, 'store'])->name('prepayments.store');

    // Profil penghuni (owner/admin tambah penghuni; tenant profil sendiri)
    Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::get('/tenants/{id}/edit', [TenantController::class, 'edit'])->whereNumber('id')->name('tenants.edit');
    Route::put('/tenants/{id}', [TenantController::class, 'update'])->whereNumber('id')->name('tenants.update');
});

