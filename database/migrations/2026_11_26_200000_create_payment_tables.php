<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Simulated payment gateways configured by the admin (NOT real gateways).
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('code', 30)->unique();
            $table->string('description', 255)->nullable();
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->string('api_key', 100)->nullable();     // dummy sandbox credentials
            $table->string('api_secret', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Test cards: only these cards can pay, and only from the linked bank account.
        Schema::create('test_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_gateway_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('card_number', 16);
            $table->string('holder_name', 100);
            $table->unsignedTinyInteger('expiry_month');
            $table->unsignedSmallInteger('expiry_year');
            $table->string('cvv', 4);
            $table->string('behavior', 20)->default('normal'); // normal | always_decline
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['payment_gateway_id', 'card_number']);
        });

        // Paid features customers can buy.
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('code', 30)->unique();
            $table->string('description', 255)->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('duration_days');
            $table->decimal('daily_transfer_limit', 15, 2);
            $table->boolean('statement_download')->default(true);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->foreignId('payment_gateway_id')->constrained();
            $table->foreignId('test_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('card_last4', 4)->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('fee', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->string('status', 20);                 // success | failed
            $table->string('failure_code', 40)->nullable();
            $table->string('failure_message', 255)->nullable();
            $table->string('transaction_reference', 30)->nullable(); // ledger reference on success
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->foreignId('payment_id')->constrained();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status', 20)->default('active'); // active | cancelled
            $table->timestamps();
            $table->index(['user_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('test_cards');
        Schema::dropIfExists('payment_gateways');
    }
};
