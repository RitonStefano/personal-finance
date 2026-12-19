<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/forgot-password', [AuthController::class, 'forgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [FinanceController::class, 'dashboard'])->name('dashboard');
    Route::get('/transaksi', [FinanceController::class, 'transactions'])->name('transactions.index');
    Route::get('/transaksi/baru', [FinanceController::class, 'createTransaction'])->name('transactions.create');
    Route::post('/transaksi', [FinanceController::class, 'storeTransaction'])->name('transactions.store');
    Route::get('/transaksi/{transaction}/edit', [FinanceController::class, 'editTransaction'])->name('transactions.edit');
    Route::put('/transaksi/{transaction}', [FinanceController::class, 'updateTransaction'])->name('transactions.update');
    Route::delete('/transaksi/{transaction}', [FinanceController::class, 'deleteTransaction'])->name('transactions.destroy');
    Route::get('/kategori', [FinanceController::class, 'categories'])->name('categories.index');
    Route::post('/kategori', [FinanceController::class, 'storeCategory'])->name('categories.store');
    Route::put('/kategori/{category}', [FinanceController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/kategori/{category}', [FinanceController::class, 'deleteCategory'])->name('categories.destroy');
    Route::get('/spending-wallet', [FinanceController::class, 'wallet'])->name('wallet.show');
    Route::get('/protected-funds', [FinanceController::class, 'protectedFunds'])->name('protected.show');
    Route::get('/pengaturan', [FinanceController::class, 'settings'])->name('settings.index');
    Route::put('/pengaturan', [FinanceController::class, 'updateSettings'])->name('settings.update');
    Route::put('/pengaturan/saldo-kas', [FinanceController::class, 'updateCashBalance'])->name('settings.cash-balance');
    Route::get('/laporan', [FinanceController::class, 'reports'])->name('reports.index');
    Route::get('/laporan/export', [FinanceController::class, 'export'])->name('reports.export');
});
