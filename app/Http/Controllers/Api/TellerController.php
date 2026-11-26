<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Services\BankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Officer cash counter: look up an account, deposit, withdraw. */
class TellerController extends ApiController
{
    public function __construct(private BankingService $banking) {}

    public function lookup(string $accountNumber): JsonResponse
    {
        $account = Account::with('user')->where('account_number', $accountNumber)->first();
        if (! $account) {
            throw new BusinessException('Account not found.', 'ACCOUNT_NOT_FOUND', 404);
        }

        return response()->json(['account' => $account->toApiArray()]);
    }

    public function deposit(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $txn = $this->banking->deposit($request->user(), $data['account_number'], (float) $data['amount'], $data['remarks'] ?? null);

        return response()->json(['message' => 'Deposit successful.', 'transaction' => $txn->toApiArray()], 201);
    }

    public function withdraw(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $txn = $this->banking->withdraw($request->user(), $data['account_number'], (float) $data['amount'], $data['remarks'] ?? null);

        return response()->json(['message' => 'Withdrawal successful.', 'transaction' => $txn->toApiArray()], 201);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'account_number' => ['required', 'digits:12'],
            'amount' => ['required', 'numeric', 'min:100', 'max:200000', 'decimal:0,2'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ], [
            'amount.min' => 'Minimum teller amount is 100.',
            'amount.max' => 'Maximum teller amount is 2,00,000.',
        ]);
    }
}
