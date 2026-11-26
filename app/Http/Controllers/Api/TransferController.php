<?php

namespace App\Http\Controllers\Api;

use App\Services\BankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransferController extends ApiController
{
    public function __construct(private BankingService $banking) {}

    public function limits(Request $request): JsonResponse
    {
        $user = $request->user();
        $limit = $user->dailyTransferLimit();
        $used = $this->banking->transferredToday($user);

        return response()->json([
            'daily_limit' => $limit,
            'used_today' => $used,
            'remaining_today' => max(0, $limit - $used),
            'max_per_transaction' => BankingService::MAX_PER_TRANSACTION,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_account_id' => ['required', 'integer'],
            'to_account_number' => ['required', 'digits:12'],
            'amount' => ['required', 'numeric', 'min:1', 'max:'.BankingService::MAX_PER_TRANSACTION, 'decimal:0,2'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ], [
            'amount.max' => 'Maximum amount per transaction is '.number_format(BankingService::MAX_PER_TRANSACTION).'.',
            'amount.decimal' => 'Amount can have at most 2 decimal places.',
        ]);

        $result = $this->banking->transfer(
            $request->user(),
            (int) $data['from_account_id'],
            $data['to_account_number'],
            (float) $data['amount'],
            $data['remarks'] ?? null,
        );

        return response()->json(['message' => 'Transfer successful.', 'transfer' => $result], 201);
    }
}
