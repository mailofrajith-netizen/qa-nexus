<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A sandbox card. Plain-text storage is intentional: this is test data, never real cards. */
class TestCard extends Model
{
    public const BEHAVIORS = ['normal', 'always_decline'];

    protected $fillable = [
        'payment_gateway_id', 'account_id', 'card_number', 'holder_name', 'expiry_month', 'expiry_year', 'cvv', 'behavior', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expiry_month' => 'integer',
        'expiry_year' => 'integer',
    ];

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function brand(): string
    {
        return match (true) {
            str_starts_with($this->card_number, '4') => 'VISA',
            (bool) preg_match('/^5[1-5]/', $this->card_number) => 'MASTERCARD',
            (bool) preg_match('/^3[47]/', $this->card_number) => 'AMEX',
            str_starts_with($this->card_number, '6') => 'RUPAY',
            default => 'CARD',
        };
    }

    public function isExpired(): bool
    {
        return now()->startOfMonth()->gt(now()->setDate($this->expiry_year, $this->expiry_month, 1)->startOfMonth());
    }

    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'card_number' => $this->card_number,
            'brand' => $this->brand(),
            'holder_name' => $this->holder_name,
            'expiry_month' => $this->expiry_month,
            'expiry_year' => $this->expiry_year,
            'expiry' => sprintf('%02d/%d', $this->expiry_month, $this->expiry_year),
            'cvv' => $this->cvv,
            'behavior' => $this->behavior,
            'is_active' => $this->is_active,
            'is_expired' => $this->isExpired(),
            'gateway' => $this->gateway ? ['id' => $this->gateway->id, 'name' => $this->gateway->name, 'code' => $this->gateway->code] : null,
            'account' => $this->account ? [
                'id' => $this->account->id,
                'account_number' => $this->account->account_number,
                'owner' => $this->account->user?->name,
                'owner_email' => $this->account->user?->email,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
