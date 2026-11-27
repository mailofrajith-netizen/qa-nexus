<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Automation support API — /api/v1/testing/*  (guarded by the "testing" middleware:
 * TESTING_API_ENABLED=true + header "X-Testing-Key"). Lets test suites create isolated,
 * ready-to-use data in ONE call instead of chaining register → KYC → approval → deposit,
 * and clean it up afterwards.
 *
 * Only users whose e-mail ends with @autotest.qanexus.test can be created or deleted here,
 * so seeded demo users are never touched (except by the full reset).
 */
class TestingController extends ApiController
{
    public const DEFAULT_PASSWORD = 'Password@123';

    /** GET /testing/status */
    public function status(): JsonResponse
    {
        return response()->json([
            'testing_api' => true,
            'reset_allowed' => (bool) config('services.testing_api.allow_reset'),
            'email_domain' => $this->domain(),
            'statement_export_seconds' => config('services.statement_export.processing_seconds'),
            'payment_delay_ms' => config('services.payment_simulator.delay_ms'),
            'max_simulated_delay_ms' => config('services.testing_api.max_delay_ms'),
        ]);
    }

    /**
     * POST /testing/customers
     * {
     *   "name": "Auto Tester",                      // optional
     *   "email": "x@autotest.qanexus.test",         // optional (generated when omitted)
     *   "password": "Password@123",                 // optional
     *   "kyc_status": "verified|pending|not_submitted|rejected",   // default verified
     *   "status": "active|inactive",                // default active
     *   "accounts": [{ "type": "savings", "balance": 100000, "status": "active|frozen|pending" }],
     *   "premium_plan": "PREMIUM_MONTHLY",          // optional: starts an active subscription
     *   "beneficiaries": ["100000000003"],          // optional: existing active account numbers
     *   "issue_token": true                         // default true: returns a Bearer token
     * }
     */
    public function createCustomer(Request $request): JsonResponse
    {
        $domain = $this->domain();
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:3', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email', 'ends_with:@'.$domain],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'kyc_status' => ['nullable', Rule::in(['verified', 'pending', 'not_submitted', 'rejected'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'accounts' => ['nullable', 'array', 'max:3'],
            'accounts.*.type' => ['required', Rule::in(Account::TYPES)],
            'accounts.*.balance' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'accounts.*.status' => ['nullable', Rule::in(['active', 'frozen', 'pending'])],
            'premium_plan' => ['nullable', 'string', 'exists:plans,code'],
            'beneficiaries' => ['nullable', 'array', 'max:10'],
            'beneficiaries.*' => ['digits:12'],
            'issue_token' => ['nullable', 'boolean'],
        ], ['email.ends_with' => "Test customers must use an @{$domain} e-mail."]);

        $kyc = $data['kyc_status'] ?? 'verified';
        $accountsSpec = $data['accounts'] ?? ($kyc === 'verified' ? [['type' => 'savings', 'balance' => 100000]] : []);
        if ($accountsSpec && $kyc !== 'verified') {
            throw new BusinessException('Accounts can only be created for a KYC-verified customer.', 'KYC_NOT_VERIFIED');
        }
        $password = $data['password'] ?? self::DEFAULT_PASSWORD;
        $officerId = User::where('role', User::ROLE_OFFICER)->value('id');

        $result = DB::transaction(function () use ($data, $kyc, $accountsSpec, $password, $officerId, $domain) {
            $suffix = now()->format('ymdHis').Str::lower(Str::random(5));
            $user = User::create([
                'name' => $data['name'] ?? 'Auto Tester '.strtoupper(substr($suffix, -5)),
                'email' => $data['email'] ?? "auto.{$suffix}@{$domain}",
                'phone' => $data['phone'] ?? '9'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT),
                'password' => $password,
                'role' => User::ROLE_CUSTOMER,
                'status' => $data['status'] ?? 'active',
                'kyc_status' => $kyc,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            if ($kyc !== 'not_submitted') {
                $user->kycSubmissions()->create([
                    'id_type' => 'PAN',
                    'id_number' => 'AUTO'.strtoupper(Str::random(1)).random_int(1000, 9999).'Z',
                    'date_of_birth' => '1992-01-15',
                    'address' => '1 Automation Avenue, Test Nagar',
                    'city' => 'Kochi',
                    'postal_code' => '682001',
                    'status' => $kyc,
                    'remarks' => $kyc === 'rejected' ? 'Document image is not readable.' : null,
                    'reviewed_by' => in_array($kyc, ['verified', 'rejected'], true) ? $officerId : null,
                    'reviewed_at' => in_array($kyc, ['verified', 'rejected'], true) ? now() : null,
                ]);
            }

            $accounts = collect($accountsSpec)->map(function ($spec) use ($user, $officerId) {
                $status = $spec['status'] ?? 'active';
                $balance = $status === 'pending' ? 0 : (float) ($spec['balance'] ?? 0);
                $account = $user->accounts()->create([
                    'account_number' => $status === 'pending' ? null : Account::generateAccountNumber(),
                    'type' => $spec['type'],
                    'balance' => $balance,
                    'status' => $status,
                    'approved_by' => $status === 'pending' ? null : $officerId,
                    'approved_at' => $status === 'pending' ? null : now(),
                ]);
                if ($balance > 0) {
                    $account->transactions()->create([
                        'reference' => Transaction::newReference('DEP'), 'type' => 'credit', 'category' => 'deposit',
                        'amount' => $balance, 'balance_after' => $balance, 'description' => 'Opening balance (test data)',
                        'performed_by' => $officerId,
                    ]);
                }

                return $account;
            });

            foreach ($data['beneficiaries'] ?? [] as $number) {
                $target = Account::with('user')->where('account_number', $number)->where('status', 'active')->first();
                if (! $target || $target->user_id === $user->id) {
                    throw new BusinessException("Beneficiary account {$number} is not an active account of another customer.", 'BENEFICIARY_ACCOUNT_INVALID');
                }
                $user->beneficiaries()->create(['name' => $target->user->name, 'nickname' => null, 'account_number' => $number]);
            }

            if (! empty($data['premium_plan'])) {
                $plan = Plan::where('code', $data['premium_plan'])->firstOrFail();
                $gateway = PaymentGateway::where('is_active', true)->orderBy('id')->firstOrFail();
                $payment = Payment::create([
                    'reference' => 'PAY'.now()->format('ymd').strtoupper(Str::random(8)),
                    'user_id' => $user->id, 'plan_id' => $plan->id, 'payment_gateway_id' => $gateway->id,
                    'card_last4' => '0000', 'amount' => $plan->price, 'fee' => 0, 'total_amount' => $plan->price,
                    'status' => 'success',
                ]);
                Subscription::create([
                    'user_id' => $user->id, 'plan_id' => $plan->id, 'payment_id' => $payment->id,
                    'starts_at' => now(), 'ends_at' => now()->addDays($plan->duration_days), 'status' => 'active',
                ]);
            }

            return [$user, $accounts];
        });

        [$user, $accounts] = $result;
        $token = ($data['issue_token'] ?? true) && $user->status === 'active' ? $user->createToken('testing-api')->plainTextToken : null;
        AuditLog::record('testing.customer_created', $user, ['email' => $user->email], null);

        return response()->json([
            'message' => 'Test customer created.',
            'user' => $user->fresh()->toPublicArray(),
            'password' => $password,
            'token' => $token,
            'accounts' => $accounts->map->toApiArray()->values(),
            'beneficiaries' => $user->beneficiaries()->get()->map->toApiArray()->values(),
            'subscription' => $user->activeSubscription()?->toApiArray(),
        ], 201);
    }

    /** DELETE /testing/customers/{id} — removes a test customer and everything they own. */
    public function deleteCustomer(int $id): JsonResponse
    {
        $user = User::find($id);
        if (! $user || ! str_ends_with($user->email, '@'.$this->domain())) {
            throw new BusinessException('Test customer not found.', 'TEST_USER_NOT_FOUND', 404);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            Subscription::where('user_id', $user->id)->delete();
            Payment::where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete(); // cascades accounts, transactions, KYC, beneficiaries, loans, exports
        });

        return response()->json(['message' => 'Test customer deleted.']);
    }

    /** DELETE /testing/customers — bulk cleanup of every @autotest user (e.g. in globalTeardown). */
    public function purgeCustomers(): JsonResponse
    {
        $ids = User::where('email', 'like', '%@'.$this->domain())->pluck('id');
        $ids->each(fn ($id) => $this->deleteCustomer($id));

        return response()->json(['message' => "Deleted {$ids->count()} test customer(s).", 'deleted' => $ids->count()]);
    }

    /** POST /testing/reset — wipes the database and restores the documented seed data. */
    public function reset(): JsonResponse
    {
        if (! config('services.testing_api.allow_reset')) {
            throw new BusinessException('Database reset is disabled on this environment.', 'RESET_DISABLED', 403);
        }
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

        return response()->json(['message' => 'Database reset to seed data.', 'reset_at' => now()->toIso8601String()]);
    }

    private function domain(): string
    {
        return config('services.testing_api.email_domain');
    }
}
