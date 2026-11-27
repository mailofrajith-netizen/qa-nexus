<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Developer smoke tests for the Phase 1 automation-support features. */
class AutomationSupportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const KEY = 'unit-test-key';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.testing_api.enabled' => true,
            'services.testing_api.key' => self::KEY,
            'services.testing_api.allow_reset' => false,
            'services.statement_export.processing_seconds' => 5,
        ]);
    }

    private function token(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => DatabaseSeeder::PASSWORD])->json('token');
    }

    public function test_health_reports_release(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonStructure(['status', 'environment', 'release']);
    }

    public function test_testing_api_is_hidden_without_key_or_when_disabled(): void
    {
        $this->postJson('/api/v1/testing/customers')->assertNotFound();
        $this->withHeader('X-Testing-Key', 'wrong')->postJson('/api/v1/testing/customers')->assertNotFound();

        config(['services.testing_api.enabled' => false]);
        $this->withHeader('X-Testing-Key', self::KEY)->getJson('/api/v1/testing/status')->assertNotFound();
    }

    public function test_create_use_and_delete_test_customer(): void
    {
        $res = $this->withHeader('X-Testing-Key', self::KEY)->postJson('/api/v1/testing/customers', [
            'accounts' => [['type' => 'savings', 'balance' => 60000], ['type' => 'current', 'balance' => 0]],
            'beneficiaries' => ['100000000003'],
            'premium_plan' => 'PREMIUM_MONTHLY',
        ])->assertCreated()
            ->assertJsonPath('user.kyc_status', 'verified')
            ->assertJsonPath('subscription.plan.code', 'PREMIUM_MONTHLY')
            ->assertJsonCount(2, 'accounts');

        $token = $res->json('token');
        $from = $res->json('accounts.0.id');
        $this->withToken($token)->postJson('/api/v1/transfers', ['from_account_id' => $from, 'to_account_number' => '100000000003', 'amount' => 55000])
            ->assertCreated(); // above the standard 50,000 limit → proves premium is active

        $this->withHeader('X-Testing-Key', self::KEY)->deleteJson('/api/v1/testing/customers/'.$res->json('user.id'))->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $res->json('user.id')]);

        // Seeded users are protected.
        $this->withHeader('X-Testing-Key', self::KEY)->deleteJson('/api/v1/testing/customers/3')->assertNotFound();
        $this->withHeader('X-Testing-Key', self::KEY)->postJson('/api/v1/testing/customers', ['email' => 'x@gmail.com'])->assertStatus(422);
    }

    public function test_reset_requires_flag(): void
    {
        $this->withHeader('X-Testing-Key', self::KEY)->postJson('/api/v1/testing/reset')
            ->assertStatus(403)->assertJson(['error_code' => 'RESET_DISABLED']);
    }

    public function test_statement_export_lifecycle(): void
    {
        $token = $this->token('john@qanexus.test');

        $start = $this->withToken($token)->postJson('/api/v1/accounts/1/statement-exports')
            ->assertStatus(202)->assertJsonPath('export.status', 'processing');
        $id = $start->json('export.id');

        $this->withToken($token)->get("/api/v1/statement-exports/{$id}/download", ['Accept' => 'application/json'])
            ->assertStatus(409)->assertJson(['error_code' => 'EXPORT_NOT_READY']);

        Carbon::setTestNow(now()->addSeconds(6));
        $this->withToken($token)->getJson("/api/v1/statement-exports/{$id}")
            ->assertOk()->assertJsonPath('export.status', 'ready')->assertJsonPath('export.progress', 100);
        $this->withToken($token)->get("/api/v1/statement-exports/{$id}/download")->assertOk();

        // No matching rows → failed
        Carbon::setTestNow();
        $failed = $this->withToken($token)->postJson('/api/v1/accounts/1/statement-exports', ['search' => 'NOPE-NOTHING'])->json('export.id');
        Carbon::setTestNow(now()->addSeconds(6));
        $this->withToken($token)->getJson("/api/v1/statement-exports/{$failed}")
            ->assertJsonPath('export.status', 'failed')->assertJsonPath('export.failure_code', 'NO_TRANSACTIONS');

        // Other customers cannot see it
        $jane = $this->token('jane@qanexus.test');
        $this->app['auth']->forgetGuards();
        $this->withToken($jane)->getJson("/api/v1/statement-exports/{$id}")->assertNotFound();
        Carbon::setTestNow();
    }

    public function test_receipt_and_sessions_api(): void
    {
        $john = $this->token('john@qanexus.test');
        $this->withToken($john)->getJson('/api/v1/transactions/DEPSEED100000000001')
            ->assertOk()->assertJsonPath('transaction.account_number', '100000000001');
        $jane = $this->token('jane@qanexus.test');
        $this->app['auth']->forgetGuards();
        $this->withToken($jane)->getJson('/api/v1/transactions/DEPSEED100000000001')->assertNotFound();
        $this->app['auth']->forgetGuards();

        $second = $this->token('john@qanexus.test');
        $sessions = $this->withToken($john)->getJson('/api/v1/sessions')->assertOk()->json('data');
        $this->assertGreaterThanOrEqual(2, count($sessions));

        $this->withToken($john)->postJson('/api/v1/sessions/revoke-others')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withToken($john)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_simulated_delay_header(): void
    {
        $this->withHeaders(['X-Testing-Key' => self::KEY, 'X-Simulate-Delay' => '50'])
            ->getJson('/api/v1/health')->assertOk()->assertHeader('X-Simulated-Delay', '50');
        $this->flushHeaders()->withHeaders(['X-Simulate-Delay' => '50'])->getJson('/api/v1/health')->assertHeaderMissing('X-Simulated-Delay');
    }
}
