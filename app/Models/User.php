<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_OFFICER = 'officer';
    public const ROLE_CUSTOMER = 'customer';
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_OFFICER, self::ROLE_CUSTOMER];

    /** Default daily transfer limit for customers without a premium plan. */
    public const STANDARD_DAILY_LIMIT = 50000;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'status', 'kyc_status', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOfficer(): bool
    {
        return $this->role === self::ROLE_OFFICER;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_OFFICER], true);
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === 'verified';
    }

    /** Maximum total amount a customer may transfer per calendar day (raised by a premium plan). */
    public function dailyTransferLimit(): float
    {
        $sub = $this->activeSubscription();

        return $sub ? (float) $sub->plan->daily_transfer_limit : (float) self::STANDARD_DAILY_LIMIT;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->current()->with('plan')->latest('ends_at')->first();
    }

    public function hasPremiumFeature(string $feature): bool
    {
        $sub = $this->activeSubscription();

        return $sub !== null && (bool) ($sub->plan->{$feature} ?? false);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function beneficiaries(): HasMany
    {
        return $this->hasMany(Beneficiary::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function kycSubmissions(): HasMany
    {
        return $this->hasMany(KycSubmission::class);
    }

    public function latestKyc(): HasOne
    {
        return $this->hasOne(KycSubmission::class)->latestOfMany();
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'status' => $this->status,
            'kyc_status' => $this->kyc_status,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
