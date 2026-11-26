<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Developer smoke tests run by CI before every merge/deploy.
 * (End-to-end Playwright suites live in the separate automation repository.)
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function token(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => DatabaseSeeder::PASSWORD])
            ->assertOk()->json('token');
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_login_page_renders_and_root_redirects(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('data-testid="login-submit"', false);
    }

    public function test_invalid_and_inactive_logins_are_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'john@qanexus.test', 'password' => 'wrong'])
            ->assertStatus(401)->assertJson(['error_code' => 'INVALID_CREDENTIALS']);
        $this->postJson('/api/v1/auth/login', ['email' => 'blocked@qanexus.test', 'password' => DatabaseSeeder::PASSWORD])
            ->assertStatus(403)->assertJson(['error_code' => 'USER_INACTIVE']);
    }

    public function test_role_guard(): void
    {
        $this->withToken($this->token('john@qanexus.test'))
            ->getJson('/api/v1/admin/users')->assertStatus(403)->assertJson(['error_code' => 'FORBIDDEN']);
    }

    public function test_transfer_moves_money_and_writes_ledger(): void
    {
        $this->withToken($this->token('john@qanexus.test'))
            ->postJson('/api/v1/transfers', ['from_account_id' => 1, 'to_account_number' => '100000000003', 'amount' => 1000])
            ->assertCreated();

        $this->assertDatabaseHas('accounts', ['account_number' => '100000000001', 'balance' => 249000]);
        $this->assertDatabaseHas('accounts', ['account_number' => '100000000003', 'balance' => 76000]);
        $this->assertDatabaseCount('transactions', 6); // 4 opening balances + debit + credit
    }

    public function test_daily_limit_is_enforced(): void
    {
        $this->withToken($this->token('john@qanexus.test'))
            ->postJson('/api/v1/transfers', ['from_account_id' => 1, 'to_account_number' => '100000000003', 'amount' => 50001])
            ->assertStatus(422)->assertJson(['error_code' => 'DAILY_LIMIT_EXCEEDED']);
    }

    public function test_payment_success_activates_premium(): void
    {
        $token = $this->token('john@qanexus.test');
        $card = ['plan_id' => 1, 'gateway_code' => 'NEXUSPAY', 'card_holder' => 'John Customer', 'expiry_month' => 12, 'expiry_year' => 2030, 'cvv' => '123'];

        $this->withToken($token)->postJson('/api/v1/payments', $card + ['card_number' => '4000000000000002'])
            ->assertStatus(402)->assertJson(['error_code' => 'CARD_DECLINED']);

        $this->withToken($token)->postJson('/api/v1/payments', $card + ['card_number' => '4111 1111 1111 1111'])
            ->assertCreated()->assertJsonPath('payment.status', 'success');

        $this->withToken($token)->getJson('/api/v1/transfers/limits')->assertJsonPath('daily_limit', 200000);
        $this->withToken($token)->get('/api/v1/accounts/1/statement')->assertOk();
    }
}
