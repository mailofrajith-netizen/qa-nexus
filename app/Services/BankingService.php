<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * All balance changes go through this service. Every movement:
 *  - runs inside a DB transaction,
 *  - locks the affected account rows (SELECT ... FOR UPDATE),
 *  - writes one ledger row per account leg into `transactions`.
 */
class BankingService
{
    public const MAX_PER_TRANSACTION = 100000;

    public function transfer(User $user, int $fromAccountId, string $toAccountNumber, float $amount, ?string $remarks = null): array
    {
        if (! $user->isKycVerified()) {
            throw new BusinessException('Complete KYC verification before making transfers.', 'KYC_NOT_VERIFIED');
        }

        $from = Account::where('id', $fromAccountId)->where('user_id', $user->id)->first();
        if (! $from) {
            throw new BusinessException('Source account not found.', 'ACCOUNT_NOT_FOUND', 404);
        }
        if (! $from->isActive()) {
            throw new BusinessException('Source account is not active.', 'ACCOUNT_INACTIVE');
        }

        $to = Account::where('account_number', $toAccountNumber)->first();
        if (! $to) {
            throw new BusinessException('Destination account does not exist.', 'DESTINATION_NOT_FOUND', 404);
        }
        if ($to->id === $from->id) {
            throw new BusinessException('Source and destination accounts must be different.', 'SAME_ACCOUNT');
        }
        if (! $to->isActive()) {
            throw new BusinessException('Destination account is not active.', 'DESTINATION_INACTIVE');
        }

        $isOwnAccount = $to->user_id === $user->id;
        if (! $isOwnAccount && ! $user->beneficiaries()->where('account_number', $toAccountNumber)->exists()) {
            throw new BusinessException('Add this account as a beneficiary before transferring.', 'BENEFICIARY_REQUIRED');
        }

        $limit = $user->dailyTransferLimit();
        $usedToday = $this->transferredToday($user);
        if ($usedToday + $amount > $limit) {
            throw new BusinessException(
                sprintf('Daily transfer limit of %s exceeded. Remaining today: %s.', number_format($limit, 2), number_format(max(0, $limit - $usedToday), 2)),
                'DAILY_LIMIT_EXCEEDED'
            );
        }

        return DB::transaction(function () use ($user, $from, $to, $amount, $remarks) {
            // Lock both rows in a consistent order to avoid deadlocks.
            $locked = Account::whereIn('id', [$from->id, $to->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $src = $locked[$from->id];
            $dst = $locked[$to->id];

            if ((float) $src->balance < $amount) {
                throw new BusinessException('Insufficient balance in the source account.', 'INSUFFICIENT_FUNDS');
            }

            $reference = Transaction::newReference('TRF');
            $description = $remarks ?: 'Fund transfer';

            $debit = $this->applyDebit($src, $amount, 'transfer', $reference, $description, $dst->account_number, $user->id);
            $this->applyCredit($dst, $amount, 'transfer', $reference, $description, $src->account_number, $user->id);

            AuditLog::record('transfer.completed', $debit, [
                'reference' => $reference, 'from' => $src->account_number, 'to' => $dst->account_number, 'amount' => $amount,
            ]);

            return [
                'reference' => $reference,
                'amount' => $amount,
                'from_account' => $src->account_number,
                'to_account' => $dst->account_number,
                'balance_after' => (float) $src->balance,
                'created_at' => $debit->created_at->toIso8601String(),
            ];
        });
    }

    /** Total amount transferred out (category=transfer, to other users or own accounts) today. */
    public function transferredToday(User $user): float
    {
        return (float) Transaction::whereIn('account_id', $user->accounts()->pluck('id'))
            ->where('type', 'debit')
            ->where('category', 'transfer')
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('amount');
    }

    public function deposit(User $officer, string $accountNumber, float $amount, ?string $remarks = null): Transaction
    {
        return DB::transaction(function () use ($officer, $accountNumber, $amount, $remarks) {
            $account = $this->lockActiveAccount($accountNumber);
            $txn = $this->applyCredit($account, $amount, 'deposit', Transaction::newReference('DEP'), $remarks ?: 'Cash deposit', null, $officer->id);
            AuditLog::record('teller.deposit', $txn, ['account' => $accountNumber, 'amount' => $amount]);

            return $txn;
        });
    }

    public function withdraw(User $officer, string $accountNumber, float $amount, ?string $remarks = null): Transaction
    {
        return DB::transaction(function () use ($officer, $accountNumber, $amount, $remarks) {
            $account = $this->lockActiveAccount($accountNumber);
            if ((float) $account->balance < $amount) {
                throw new BusinessException('Insufficient balance for withdrawal.', 'INSUFFICIENT_FUNDS');
            }
            $txn = $this->applyDebit($account, $amount, 'withdrawal', Transaction::newReference('WDL'), $remarks ?: 'Cash withdrawal', null, $officer->id);
            AuditLog::record('teller.withdraw', $txn, ['account' => $accountNumber, 'amount' => $amount]);

            return $txn;
        });
    }

    /** Debit an account that the caller has already locked inside a DB transaction. */
    public function applyDebit(Account $account, float $amount, string $category, string $reference, string $description, ?string $counterparty, ?int $performedBy): Transaction
    {
        $account->balance = round((float) $account->balance - $amount, 2);
        $account->save();

        return $account->transactions()->create([
            'reference' => $reference,
            'type' => 'debit',
            'category' => $category,
            'amount' => $amount,
            'balance_after' => $account->balance,
            'description' => $description,
            'counterparty_account' => $counterparty,
            'performed_by' => $performedBy,
        ]);
    }

    /** Credit an account that the caller has already locked inside a DB transaction. */
    public function applyCredit(Account $account, float $amount, string $category, string $reference, string $description, ?string $counterparty, ?int $performedBy): Transaction
    {
        $account->balance = round((float) $account->balance + $amount, 2);
        $account->save();

        return $account->transactions()->create([
            'reference' => $reference,
            'type' => 'credit',
            'category' => $category,
            'amount' => $amount,
            'balance_after' => $account->balance,
            'description' => $description,
            'counterparty_account' => $counterparty,
            'performed_by' => $performedBy,
        ]);
    }

    private function lockActiveAccount(string $accountNumber): Account
    {
        $account = Account::where('account_number', $accountNumber)->lockForUpdate()->first();
        if (! $account) {
            throw new BusinessException('Account not found.', 'ACCOUNT_NOT_FOUND', 404);
        }
        if (! $account->isActive()) {
            throw new BusinessException('Account is not active.', 'ACCOUNT_INACTIVE');
        }

        return $account;
    }
}
