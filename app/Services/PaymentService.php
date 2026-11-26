<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\TestCard;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Simulated card payment processor.
 *
 * Pre-checks (plan, gateway, existing subscription) throw BusinessException and
 * create NO payment record. Card-level checks create a FAILED payment record so
 * they appear in payment history, exactly like a real gateway decline.
 *
 * Card checks, in order:
 *   CARD_NOT_FOUND → CARD_BLOCKED → INVALID_EXPIRY → CARD_EXPIRED → INVALID_CVV →
 *   CARD_NOT_LINKED → ACCOUNT_INACTIVE → CARD_DECLINED → INSUFFICIENT_FUNDS
 */
class PaymentService
{
    public function __construct(private BankingService $banking) {}

    public function purchasePlan(User $user, array $input): Payment
    {
        $plan = Plan::where('id', $input['plan_id'])->where('is_active', true)->first();
        if (! $plan) {
            throw new BusinessException('This plan is not available.', 'PLAN_NOT_AVAILABLE');
        }

        $gateway = PaymentGateway::where('code', $input['gateway_code'])->first();
        if (! $gateway || ! $gateway->is_active) {
            throw new BusinessException('The selected payment gateway is currently unavailable.', 'GATEWAY_UNAVAILABLE');
        }

        if ($current = $user->activeSubscription()) {
            throw new BusinessException(
                "You already have an active {$current->plan->name} subscription until {$current->ends_at->format('d M Y')}.",
                'SUBSCRIPTION_ACTIVE'
            );
        }

        $this->simulateNetworkDelay();

        $amount = (float) $plan->price;
        $fee = $gateway->feeFor($amount);
        $total = round($amount + $fee, 2);
        $cardNumber = preg_replace('/\D/', '', $input['card_number']);

        $base = [
            'reference' => 'PAY'.now()->format('ymd').strtoupper(Str::random(8)),
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'payment_gateway_id' => $gateway->id,
            'card_last4' => substr($cardNumber, -4),
            'amount' => $amount,
            'fee' => $fee,
            'total_amount' => $total,
        ];

        $card = TestCard::with('account')->where('payment_gateway_id', $gateway->id)->where('card_number', $cardNumber)->first();
        $failure = $this->validateCard($card, $user, $input, $total);

        if ($failure) {
            [$code, $message] = $failure;
            $payment = Payment::create($base + [
                'test_card_id' => $card?->id,
                'status' => 'failed',
                'failure_code' => $code,
                'failure_message' => $message,
            ]);
            AuditLog::record('payment.failed', $payment, ['code' => $code, 'plan' => $plan->code]);

            return $payment->load(['plan', 'gateway']);
        }

        $payment = DB::transaction(function () use ($user, $plan, $card, $base, $total) {
            $account = Account::whereKey($card->account_id)->lockForUpdate()->first();
            if ((float) $account->balance < $total) { // re-check under lock
                return Payment::create($base + [
                    'test_card_id' => $card->id, 'status' => 'failed',
                    'failure_code' => 'INSUFFICIENT_FUNDS', 'failure_message' => 'Insufficient funds in the linked account.',
                ]);
            }

            $txnRef = Transaction::newReference('PMT');
            $this->banking->applyDebit($account, $total, 'payment', $txnRef, "Subscription: {$plan->name} ({$base['reference']})", null, $user->id);

            $payment = Payment::create($base + [
                'test_card_id' => $card->id,
                'status' => 'success',
                'transaction_reference' => $txnRef,
            ]);

            Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'payment_id' => $payment->id,
                'starts_at' => now(),
                'ends_at' => now()->addDays($plan->duration_days),
                'status' => 'active',
            ]);

            return $payment;
        });

        AuditLog::record('payment.'.$payment->status, $payment, ['plan' => $plan->code, 'total' => $total]);

        return $payment->load(['plan', 'gateway']);
    }

    /** @return array{0:string,1:string}|null  [error_code, message] or null when the card may be charged. */
    private function validateCard(?TestCard $card, User $user, array $input, float $total): ?array
    {
        if (! $card) {
            return ['CARD_NOT_FOUND', 'Invalid card number for the selected gateway.'];
        }
        if (! $card->is_active) {
            return ['CARD_BLOCKED', 'This card has been blocked.'];
        }
        if ((int) $input['expiry_month'] !== $card->expiry_month || (int) $input['expiry_year'] !== $card->expiry_year) {
            return ['INVALID_EXPIRY', 'Card expiry date is incorrect.'];
        }
        if ($card->isExpired()) {
            return ['CARD_EXPIRED', 'This card has expired.'];
        }
        if ((string) $input['cvv'] !== (string) $card->cvv) {
            return ['INVALID_CVV', 'Incorrect CVV.'];
        }
        if (! $card->account || $card->account->user_id !== $user->id) {
            return ['CARD_NOT_LINKED', 'This card is not linked to any of your bank accounts.'];
        }
        if (! $card->account->isActive()) {
            return ['ACCOUNT_INACTIVE', 'The bank account linked to this card is not active.'];
        }
        if ($card->behavior === 'always_decline') {
            return ['CARD_DECLINED', 'The issuing bank declined this transaction.'];
        }
        if ((float) $card->account->balance < $total) {
            return ['INSUFFICIENT_FUNDS', 'Insufficient funds in the linked account.'];
        }

        return null;
    }

    /** Makes loaders/spinners observable in UI tests. Configure with PAYMENT_DELAY_MS (0 disables). */
    private function simulateNetworkDelay(): void
    {
        $ms = (int) config('services.payment_simulator.delay_ms', 0);
        if ($ms > 0) {
            usleep(min($ms, 10000) * 1000);
        }
    }
}
