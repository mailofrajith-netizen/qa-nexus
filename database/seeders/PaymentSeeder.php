<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\TestCard;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Payment sandbox data.
 *
 * Gateways: NEXUSPAY (2% fee, active), DEMOPAY (1.5% fee, active), LEGACYPAY (inactive)
 *
 * Test cards (all CVV/expiry exactly as listed):
 *   4111 1111 1111 1111  NEXUSPAY  12/2030 CVV 123  john  → 100000000001  success
 *   5555 5555 5555 4444  DEMOPAY   12/2030 CVV 321  john  → 100000000002  success
 *   4000 0000 0000 0002  NEXUSPAY  12/2030 CVV 123  john  → 100000000001  always declined
 *   4000 0000 0000 0069  NEXUSPAY  01/2024 CVV 123  john  → 100000000001  expired
 *   4000 0000 0000 0119  NEXUSPAY  12/2030 CVV 123  john  → 100000000001  blocked (inactive)
 *   4242 4242 4242 4242  NEXUSPAY  06/2029 CVV 456  jane  → 100000000003  success
 *   4000 0000 0000 9995  NEXUSPAY  06/2029 CVV 456  jane  → 100000000004  insufficient funds (balance 50)
 */
class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        $nexus = PaymentGateway::create([
            'name' => 'NexusPay', 'code' => 'NEXUSPAY', 'description' => 'Default sandbox card gateway',
            'fee_percent' => 2.00, 'api_key' => 'pk_test_nexus_51Hq9', 'api_secret' => 'sk_test_nexus_9f8e7d6c', 'is_active' => true,
        ]);
        $demo = PaymentGateway::create([
            'name' => 'DemoPay', 'code' => 'DEMOPAY', 'description' => 'Secondary sandbox gateway with lower fees',
            'fee_percent' => 1.50, 'api_key' => 'pk_test_demo_77Ab', 'api_secret' => 'sk_test_demo_1a2b3c4d', 'is_active' => true,
        ]);
        PaymentGateway::create([
            'name' => 'LegacyPay', 'code' => 'LEGACYPAY', 'description' => 'Disabled gateway (for negative tests)',
            'fee_percent' => 3.00, 'api_key' => 'pk_test_legacy_00', 'api_secret' => 'sk_test_legacy_0000', 'is_active' => false,
        ]);

        // Low-balance account for jane, used by the insufficient-funds card.
        $jane = User::where('email', 'jane@qanexus.test')->first();
        $officerId = User::where('email', 'officer@qanexus.test')->value('id');
        $low = $jane->accounts()->create([
            'account_number' => '100000000004', 'type' => 'current', 'balance' => 50, 'status' => 'active',
            'approved_by' => $officerId, 'approved_at' => now(),
        ]);
        $low->transactions()->create([
            'reference' => 'DEPSEED100000000004', 'type' => 'credit', 'category' => 'deposit', 'amount' => 50,
            'balance_after' => 50, 'description' => 'Opening balance', 'performed_by' => $officerId,
        ]);

        $acc = fn (string $n) => Account::where('account_number', $n)->value('id');
        $cards = [
            [$nexus, '4111111111111111', 'John Customer', 12, 2030, '123', '100000000001', 'normal', true],
            [$demo, '5555555555554444', 'John Customer', 12, 2030, '321', '100000000002', 'normal', true],
            [$nexus, '4000000000000002', 'John Customer', 12, 2030, '123', '100000000001', 'always_decline', true],
            [$nexus, '4000000000000069', 'John Customer', 1, 2024, '123', '100000000001', 'normal', true],
            [$nexus, '4000000000000119', 'John Customer', 12, 2030, '123', '100000000001', 'normal', false],
            [$nexus, '4242424242424242', 'Jane Customer', 6, 2029, '456', '100000000003', 'normal', true],
            [$nexus, '4000000000009995', 'Jane Customer', 6, 2029, '456', '100000000004', 'normal', true],
        ];
        foreach ($cards as [$gw, $number, $holder, $mm, $yy, $cvv, $accNo, $behavior, $active]) {
            TestCard::create([
                'payment_gateway_id' => $gw->id, 'account_id' => $acc($accNo), 'card_number' => $number,
                'holder_name' => $holder, 'expiry_month' => $mm, 'expiry_year' => $yy, 'cvv' => $cvv,
                'behavior' => $behavior, 'is_active' => $active,
            ]);
        }

        Plan::create([
            'name' => 'Premium Monthly', 'code' => 'PREMIUM_MONTHLY', 'description' => 'Higher limits and statements for 30 days',
            'price' => 199, 'duration_days' => 30, 'daily_transfer_limit' => 200000, 'statement_download' => true,
            'features' => ['Daily transfer limit ₹2,00,000', 'CSV statement download', 'Premium badge'], 'is_active' => true,
        ]);
        Plan::create([
            'name' => 'Premium Yearly', 'code' => 'PREMIUM_YEARLY', 'description' => 'Best value — 12 months of Premium',
            'price' => 1999, 'duration_days' => 365, 'daily_transfer_limit' => 500000, 'statement_download' => true,
            'features' => ['Daily transfer limit ₹5,00,000', 'CSV statement download', 'Premium badge', '2 months free'], 'is_active' => true,
        ]);
        Plan::create([
            'name' => 'Business Quarterly', 'code' => 'BUSINESS_QUARTERLY', 'description' => 'Retired plan (inactive)',
            'price' => 999, 'duration_days' => 90, 'daily_transfer_limit' => 1000000, 'statement_download' => true,
            'features' => ['Daily transfer limit ₹10,00,000'], 'is_active' => false,
        ]);
    }
}
