<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Transaction extends Model
{
    public const CATEGORIES = ['transfer', 'deposit', 'withdrawal', 'loan_disbursal', 'payment'];

    protected $fillable = [
        'reference', 'account_id', 'type', 'category', 'amount', 'balance_after',
        'description', 'counterparty_account', 'performed_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public static function newReference(string $prefix = 'TXN'): string
    {
        return $prefix.now()->format('ymd').strtoupper(Str::random(8));
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'type' => $this->type,
            'category' => $this->category,
            'amount' => (float) $this->amount,
            'balance_after' => (float) $this->balance_after,
            'description' => $this->description,
            'counterparty_account' => $this->counterparty_account,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
