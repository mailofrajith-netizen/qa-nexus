<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    /** Annual interest rate (%) per loan type. */
    public const RATES = ['personal' => 12.50, 'vehicle' => 9.75, 'education' => 8.25];
    public const MIN_AMOUNT = 10000;
    public const MAX_AMOUNT = 1000000;
    public const MIN_TENURE = 6;
    public const MAX_TENURE = 60;

    protected $fillable = [
        'reference', 'user_id', 'account_id', 'loan_type', 'amount', 'tenure_months', 'interest_rate',
        'emi', 'purpose', 'status', 'remarks', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'emi' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Reducing-balance EMI: P * r * (1+r)^n / ((1+r)^n - 1), r = monthly rate. */
    public static function calculateEmi(float $principal, float $annualRate, int $months): array
    {
        $r = $annualRate / 12 / 100;
        $emi = $r == 0.0
            ? $principal / $months
            : $principal * $r * pow(1 + $r, $months) / (pow(1 + $r, $months) - 1);
        $emi = round($emi, 2);
        $total = round($emi * $months, 2);

        return [
            'principal' => round($principal, 2),
            'interest_rate' => $annualRate,
            'tenure_months' => $months,
            'emi' => $emi,
            'total_payable' => $total,
            'total_interest' => round($total - $principal, 2),
        ];
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'loan_type' => $this->loan_type,
            'amount' => (float) $this->amount,
            'tenure_months' => $this->tenure_months,
            'interest_rate' => (float) $this->interest_rate,
            'emi' => (float) $this->emi,
            'purpose' => $this->purpose,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'account_number' => $this->account?->account_number,
            'applicant' => $this->relationLoaded('user')
                ? ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email]
                : null,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
