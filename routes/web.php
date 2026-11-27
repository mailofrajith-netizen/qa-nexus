<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DocsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(auth()->check() ? '/dashboard' : '/login'));

// Public test documentation (served from /docs in the repo)
Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/{slug}', [DocsController::class, 'show'])->name('docs.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', fn () => view(auth()->user()->isCustomer() ? 'pages.customer.dashboard' : 'pages.dashboard'))
        ->name('dashboard');
    Route::view('/profile', 'pages.profile')->name('profile');

    Route::middleware('role:customer')->group(function () {
        Route::view('/kyc', 'pages.customer.kyc')->name('kyc');
        Route::view('/accounts', 'pages.customer.accounts')->name('accounts');
        Route::get('/accounts/{id}', fn (int $id) => view('pages.customer.account-detail', ['accountId' => $id]))
            ->whereNumber('id')->name('accounts.show');
        Route::view('/beneficiaries', 'pages.customer.beneficiaries')->name('beneficiaries');
        Route::view('/transfer', 'pages.customer.transfer')->name('transfer');
        Route::view('/loans', 'pages.customer.loans')->name('loans');
        Route::view('/plans', 'pages.customer.plans')->name('plans');
        Route::get('/checkout/{planId}', fn (int $planId) => view('pages.customer.checkout', ['planId' => $planId]))
            ->whereNumber('planId')->name('checkout');
        // Printable transaction receipt, opened in a NEW TAB from the transfer result / transaction list.
        Route::get('/receipts/{reference}', fn (string $reference) => view('pages.customer.receipt', ['reference' => $reference]))
            ->where('reference', '[A-Za-z0-9]{6,40}')->name('receipt');
    });

    Route::middleware('role:officer,admin')->prefix('officer')->name('officer.')->group(function () {
        Route::view('/kyc', 'pages.officer.kyc')->name('kyc');
        Route::view('/accounts', 'pages.officer.accounts')->name('accounts');
        Route::view('/loans', 'pages.officer.loans')->name('loans');
        Route::view('/teller', 'pages.officer.teller')->name('teller');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/users', 'pages.admin.users')->name('users');
        Route::view('/audit-logs', 'pages.admin.audit-logs')->name('audit');
        Route::view('/payment-gateways', 'pages.admin.payment-gateways')->name('gateways');
        Route::view('/test-cards', 'pages.admin.test-cards')->name('cards');
        Route::view('/plans', 'pages.admin.plans')->name('plans');
        Route::view('/payments', 'pages.admin.payments')->name('payments');
    });
});
