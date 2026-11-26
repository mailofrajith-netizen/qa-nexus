<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycSubmission extends Model
{
    public const ID_TYPES = ['PAN', 'AADHAAR', 'PASSPORT'];

    protected $fillable = [
        'user_id', 'id_type', 'id_number', 'date_of_birth', 'address', 'city', 'postal_code',
        'status', 'remarks', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date:Y-m-d',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'id_type' => $this->id_type,
            'id_number' => $this->id_number,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'address' => $this->address,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => $this->relationLoaded('user') ? ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email] : null,
        ];
    }
}
