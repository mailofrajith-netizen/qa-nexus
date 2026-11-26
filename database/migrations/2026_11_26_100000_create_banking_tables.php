<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('id_type', 20);            // PAN | AADHAAR | PASSPORT
            $table->string('id_number', 30);
            $table->date('date_of_birth');
            $table->string('address', 255);
            $table->string('city', 100);
            $table->string('postal_code', 12);
            $table->string('status', 20)->default('pending'); // pending | verified | rejected
            $table->string('remarks', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('account_number', 20)->nullable()->unique(); // generated on approval
            $table->string('type', 20);                                 // savings | current
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('status', 20)->default('pending');           // pending | active | rejected | frozen
            $table->string('remarks', 255)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('nickname', 50)->nullable();
            $table->string('account_number', 20);
            $table->timestamps();
            $table->unique(['user_id', 'account_number']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->index();      // shared by both legs of a transfer
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                    // credit | debit
            $table->string('category', 30);                // transfer | deposit | withdrawal | loan_disbursal | payment
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('description', 255)->nullable();
            $table->string('counterparty_account', 20)->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['account_id', 'created_at']);
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete(); // disbursement account
            $table->string('loan_type', 20);               // personal | vehicle | education
            $table->decimal('amount', 15, 2);
            $table->unsignedSmallInteger('tenure_months');
            $table->decimal('interest_rate', 5, 2);
            $table->decimal('emi', 15, 2);
            $table->string('purpose', 255);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->string('remarks', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('entity_type', 60)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('beneficiaries');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('kyc_submissions');
    }
};
