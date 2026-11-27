<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receipt data for one transaction (the UI opens receipts in a new browser tab). */
class TransactionController extends ApiController
{
    /** GET /transactions/{reference} */
    public function show(Request $request, string $reference): JsonResponse
    {
        $accountIds = $request->user()->accounts()->pluck('id');
        $legs = Transaction::with('account')->where('reference', $reference)->whereIn('account_id', $accountIds)->get();
        if ($legs->isEmpty()) {
            // 404 (not 403) so customers cannot probe other customers' references.
            throw new BusinessException('Transaction not found.', 'TRANSACTION_NOT_FOUND', 404);
        }
        $txn = $legs->firstWhere('type', 'debit') ?? $legs->first();

        return response()->json(['transaction' => $txn->toApiArray() + [
            'account_number' => $txn->account->account_number,
            'account_type' => $txn->account->type,
            'customer_name' => $request->user()->name,
        ]]);
    }
}
