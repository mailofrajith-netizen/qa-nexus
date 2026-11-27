<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\PaymentConfigController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BeneficiaryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KycController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\TellerController;
use App\Http\Controllers\Api\TestingController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| QA Nexus Bank API  —  base URL: /api/v1
|--------------------------------------------------------------------------
| Auth: "Authorization: Bearer <token>" (from POST /auth/login), or the
| browser session cookie when called from the web UI (Sanctum SPA mode).
*/

Route::prefix('v1')->group(function () {
    // "release" = <UTC timestamp>-<git sha> of the deployed build (written by the deploy workflow),
    // so a CI test run can record exactly which build it tested.
    Route::get('health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'environment' => app()->environment(),
        'release' => is_file(base_path('RELEASE')) ? trim((string) file_get_contents(base_path('RELEASE'))) : 'local',
        'time' => now()->toIso8601String(),
    ]));

    // Rate limits are lifted for requests carrying a valid X-Testing-Key (parallel CI workers).
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // ---------- Automation support (404 unless TESTING_API_ENABLED + X-Testing-Key) ----------
    Route::middleware('testing')->prefix('testing')->group(function () {
        Route::get('status', [TestingController::class, 'status']);
        Route::post('customers', [TestingController::class, 'createCustomer']);
        Route::delete('customers', [TestingController::class, 'purgeCustomers']);
        Route::delete('customers/{id}', [TestingController::class, 'deleteCustomer'])->whereNumber('id');
        Route::post('reset', [TestingController::class, 'reset']);
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        // Where you're logged in: browser sessions + API tokens
        Route::get('sessions', [SessionController::class, 'index']);
        Route::post('sessions/revoke-others', [SessionController::class, 'revokeOthers']);
        Route::delete('sessions/{id}', [SessionController::class, 'destroy']);

        Route::get('profile', [ProfileController::class, 'show']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'changePassword']);

        Route::get('dashboard', DashboardController::class);

        Route::get('loans/rates', [LoanController::class, 'rates']);
        Route::post('loans/emi-calculator', [LoanController::class, 'calculateEmi']);

        // ---------- Customer ----------
        Route::middleware('role:customer')->group(function () {
            Route::get('kyc', [KycController::class, 'show']);
            Route::post('kyc', [KycController::class, 'store']);

            Route::get('accounts', [AccountController::class, 'index']);
            Route::post('accounts', [AccountController::class, 'store']);
            Route::get('accounts/{account}', [AccountController::class, 'show']);
            Route::get('accounts/{account}/transactions', [AccountController::class, 'transactions']);
            Route::get('accounts/{account}/statement', [AccountController::class, 'statement']);
            Route::post('accounts/{account}/statement-exports', [AccountController::class, 'requestExport']);
            Route::get('statement-exports', [AccountController::class, 'exports']);
            Route::get('statement-exports/{id}', [AccountController::class, 'showExport'])->whereNumber('id');
            Route::get('statement-exports/{id}/download', [AccountController::class, 'downloadExport'])->whereNumber('id');

            Route::get('transactions/{reference}', [TransactionController::class, 'show']);

            Route::get('beneficiaries', [BeneficiaryController::class, 'index']);
            Route::post('beneficiaries', [BeneficiaryController::class, 'store']);
            Route::delete('beneficiaries/{beneficiary}', [BeneficiaryController::class, 'destroy']);

            Route::get('transfers/limits', [TransferController::class, 'limits']);
            Route::post('transfers', [TransferController::class, 'store']);

            Route::get('loans', [LoanController::class, 'index']);
            Route::post('loans', [LoanController::class, 'store']);

            // Premium plans & simulated payment gateway
            Route::get('plans', [PaymentController::class, 'plans']);
            Route::get('payment-gateways', [PaymentController::class, 'gateways']);
            Route::get('subscription', [PaymentController::class, 'subscription']);
            Route::get('payments', [PaymentController::class, 'index']);
            Route::get('payments/{reference}', [PaymentController::class, 'show']);
            Route::post('payments', [PaymentController::class, 'store'])->middleware('throttle:20,1');
        });

        // ---------- Officer + Admin ----------
        Route::middleware('role:officer,admin')->prefix('officer')->group(function () {
            Route::get('kyc', [KycController::class, 'index']);
            Route::post('kyc/{kyc}/approve', [KycController::class, 'approve']);
            Route::post('kyc/{kyc}/reject', [KycController::class, 'reject']);

            Route::get('accounts', [AccountController::class, 'officerIndex']);
            Route::post('accounts/{account}/approve', [AccountController::class, 'approve']);
            Route::post('accounts/{account}/reject', [AccountController::class, 'reject']);
            Route::post('accounts/{account}/freeze', [AccountController::class, 'freeze']);
            Route::post('accounts/{account}/unfreeze', [AccountController::class, 'unfreeze']);

            Route::get('loans', [LoanController::class, 'officerIndex']);
            Route::post('loans/{loan}/approve', [LoanController::class, 'approve']);
            Route::post('loans/{loan}/reject', [LoanController::class, 'reject']);

            Route::get('teller/accounts/{accountNumber}', [TellerController::class, 'lookup']);
            Route::post('teller/deposit', [TellerController::class, 'deposit']);
            Route::post('teller/withdraw', [TellerController::class, 'withdraw']);
        });

        // ---------- Admin ----------
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('users', [UserController::class, 'index']);
            Route::post('users', [UserController::class, 'store']);
            Route::get('users/{user}', [UserController::class, 'show']);
            Route::patch('users/{user}', [UserController::class, 'update']);
            Route::get('audit-logs', [AuditLogController::class, 'index']);

            Route::get('payment-gateways', [PaymentConfigController::class, 'gateways']);
            Route::post('payment-gateways', [PaymentConfigController::class, 'storeGateway']);
            Route::patch('payment-gateways/{gateway}', [PaymentConfigController::class, 'updateGateway']);

            Route::get('test-cards', [PaymentConfigController::class, 'cards']);
            Route::post('test-cards', [PaymentConfigController::class, 'storeCard']);
            Route::patch('test-cards/{card}', [PaymentConfigController::class, 'updateCard']);
            Route::delete('test-cards/{card}', [PaymentConfigController::class, 'destroyCard']);

            Route::get('plans', [PaymentConfigController::class, 'plans']);
            Route::post('plans', [PaymentConfigController::class, 'storePlan']);
            Route::patch('plans/{plan}', [PaymentConfigController::class, 'updatePlan']);

            Route::get('payments', [PaymentConfigController::class, 'payments']);
        });
    });
});

Route::fallback(fn () => response()->json(['message' => 'Endpoint not found.', 'error_code' => 'NOT_FOUND'], 404));
