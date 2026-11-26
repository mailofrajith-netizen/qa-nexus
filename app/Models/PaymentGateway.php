<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentGateway extends Model
{
    protected $fillable = ['name', 'code', 'description', 'fee_percent', 'api_key', 'api_secret', 'is_active'];

    protected $hidden = ['api_secret'];

    protected $casts = [
        'fee_percent' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function testCards(): HasMany
    {
        return $this->hasMany(TestCard::class);
    }

    public function feeFor(float $amount): float
    {
        return round($amount * (float) $this->fee_percent / 100, 2);
    }

    /** Fields safe to show customers at checkout. */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'fee_percent' => (float) $this->fee_percent,
        ];
    }

    public function toAdminArray(): array
    {
        return $this->toPublicArray() + [
            'api_key' => $this->api_key,
            'api_secret_masked' => $this->api_secret ? str_repeat('•', 8).substr($this->api_secret, -4) : null,
            'is_active' => $this->is_active,
            'test_cards_count' => $this->test_cards_count ?? $this->testCards()->count(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
