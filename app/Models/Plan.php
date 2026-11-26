<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'code', 'description', 'price', 'duration_days', 'daily_transfer_limit', 'statement_download', 'features', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'daily_transfer_limit' => 'decimal:2',
        'statement_download' => 'boolean',
        'features' => 'array',
        'is_active' => 'boolean',
    ];

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'price' => (float) $this->price,
            'duration_days' => $this->duration_days,
            'daily_transfer_limit' => (float) $this->daily_transfer_limit,
            'statement_download' => $this->statement_download,
            'features' => $this->features ?? [],
            'is_active' => $this->is_active,
        ];
    }
}
