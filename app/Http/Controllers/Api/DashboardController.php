<?php

namespace App\Http\Controllers\Api;

use App\Models\Account;
use App\Models\KycSubmission;
use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /dashboard — returns a role-specific summary for the logged-in user. */
class DashboardController extends ApiController
{
    public function __construct(private BankingService $banking) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json($user->isCustomer() ? $this->customer($user) : $this->staff($user));
    }

    private function customer(User $user): array
    {
        $accounts = $user->accounts()->get();
        $accountIds = $accounts->pluck('id');

        return [
            'role' => 'customer',
            'kyc_status' => $user->kyc_status,
            'total_balance' => (float) $accounts->where('status', 'active')->sum('balance'),
            'accounts' => $accounts->map->toApiArray(),
            'beneficiaries_count' => $user->beneficiaries()->count(),
            'active_loans' => $user->loans()->where('status', 'approved')->count(),
            'pending_loans' => $user->loans()->where('status', 'pending')->count(),
            'daily_limit' => $user->dailyTransferLimit(),
            'transferred_today' => $this->banking->transferredToday($user),
            'recent_transactions' => Transaction::with('account')->whereIn('account_id', $accountIds)
                ->latest('id')->limit(5)->get()
                ->map(fn ($t) => $t->toApiArray() + ['account_number' => $t->account->account_number]),
        ];
    }

    private function staff(User $user): array
    {
        $data = [
            'role' => $user->role,
            'pending_kyc' => KycSubmission::where('status', 'pending')->count(),
            'pending_accounts' => Account::where('status', 'pending')->count(),
            'pending_loans' => Loan::where('status', 'pending')->count(),
            'todays_transactions' => Transaction::where('created_at', '>=', now()->startOfDay())->count(),
        ];

        if ($user->isAdmin()) {
            $data += [
                'total_customers' => User::where('role', 'customer')->count(),
                'total_staff' => User::whereIn('role', ['admin', 'officer'])->count(),
                'active_accounts' => Account::where('status', 'active')->count(),
                'total_deposits' => (float) Account::where('status', 'active')->sum('balance'),
                'loans_disbursed' => (float) Loan::where('status', 'approved')->sum('amount'),
            ];
        }

        return $data;
    }
}
