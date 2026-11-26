<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'plan_id', 'payment_gateway_id', 'test_card_id', 'card_last4', 'amount', 'fee',
        'total_amount', 'status', 'failure_code', 'failure_message', 'transaction_reference',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'plan' => $this->plan ? ['id' => $this->plan->id, 'name' => $this->plan->name, 'code' => $this->plan->code] : null,
            'gateway' => $this->gateway ? ['name' => $this->gateway->name, 'code' => $this->gateway->code] : null,
            'card_last4' => $this->card_last4,
            'amount' => (float) $this->amount,
            'fee' => (float) $this->fee,
            'total_amount' => (float) $this->total_amount,
            'failure_code' => $this->failure_code,
            'failure_message' => $this->failure_message,
            'transaction_reference' => $this->transaction_reference,
            'customer' => $this->relationLoaded('user') ? ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
