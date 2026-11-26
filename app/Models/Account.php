<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    public const TYPES = ['savings', 'current'];

    protected $fillable = [
        'user_id', 'account_number', 'type', 'balance', 'status', 'remarks', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Generates a unique 12-digit account number, e.g. 100012345678. */
    public static function generateAccountNumber(): string
    {
        do {
            $number = '1000'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (static::where('account_number', $number)->exists());

        return $number;
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'account_number' => $this->account_number,
            'type' => $this->type,
            'balance' => (float) $this->balance,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'owner' => $this->relationLoaded('user')
                ? ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email]
                : null,
        ];
    }
}
