<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Deterministic test data. All users share the password: Password@123
 *
 *  admin@qanexus.test    admin
 *  officer@qanexus.test  officer
 *  john@qanexus.test     customer, KYC verified, 2 accounts (100000000001, 100000000002)
 *  jane@qanexus.test     customer, KYC verified, 1 account  (100000000003)
 *  ravi@qanexus.test     customer, KYC pending
 *  newuser@qanexus.test  customer, KYC not submitted
 *  blocked@qanexus.test  customer, inactive (login must fail)
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'Password@123';

    public function run(): void
    {
        $admin = $this->user('QA Admin', 'admin@qanexus.test', 'admin', 'not_submitted', '9000000001');
        $officer = $this->user('Olivia Officer', 'officer@qanexus.test', 'officer', 'not_submitted', '9000000002');

        $john = $this->user('John Customer', 'john@qanexus.test', 'customer', 'verified', '9000000003');
        $jane = $this->user('Jane Customer', 'jane@qanexus.test', 'customer', 'verified', '9000000004');
        $ravi = $this->user('Ravi Pending', 'ravi@qanexus.test', 'customer', 'pending', '9000000005');
        $this->user('New User', 'newuser@qanexus.test', 'customer', 'not_submitted', '9000000006');
        $this->user('Blocked User', 'blocked@qanexus.test', 'customer', 'verified', '9000000007', 'inactive');

        foreach ([$john, $jane] as $c) {
            $c->kycSubmissions()->create([
                'id_type' => 'PAN', 'id_number' => $c->id === $john->id ? 'ABCDE1234F' : 'PQRST6789K',
                'date_of_birth' => '1990-05-15', 'address' => '221B Baker Street, MG Road', 'city' => 'Kochi',
                'postal_code' => '682001', 'status' => 'verified', 'reviewed_by' => $officer->id, 'reviewed_at' => now(),
            ]);
        }
        $ravi->kycSubmissions()->create([
            'id_type' => 'AADHAAR', 'id_number' => '123412341234', 'date_of_birth' => '1995-08-20',
            'address' => '12 Lake View Road, Kakkanad', 'city' => 'Kochi', 'postal_code' => '682030', 'status' => 'pending',
        ]);

        $this->account($john, '100000000001', 'savings', 250000, $officer);
        $this->account($john, '100000000002', 'current', 50000, $officer);
        $this->account($jane, '100000000003', 'savings', 75000, $officer);
        $john->accounts()->create(['type' => 'savings', 'status' => 'pending', 'balance' => 0]); // pending request for officer queue

        $john->beneficiaries()->create(['name' => 'Jane Customer', 'nickname' => 'Jane', 'account_number' => '100000000003']);

        $this->call(PaymentSeeder::class);
    }

    private function user(string $name, string $email, string $role, string $kyc, string $phone, string $status = 'active'): User
    {
        return User::create([
            'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => self::PASSWORD,
            'role' => $role, 'kyc_status' => $kyc, 'status' => $status, 'email_verified_at' => now(),
        ]);
    }

    private function account(User $owner, string $number, string $type, float $opening, User $officer): Account
    {
        $account = $owner->accounts()->create([
            'account_number' => $number, 'type' => $type, 'balance' => $opening, 'status' => 'active',
            'approved_by' => $officer->id, 'approved_at' => now(),
        ]);
        $account->transactions()->create([
            'reference' => 'DEPSEED'.$number, 'type' => 'credit', 'category' => 'deposit', 'amount' => $opening,
            'balance_after' => $opening, 'description' => 'Opening balance', 'performed_by' => $officer->id,
        ]);

        return $account;
    }
}
