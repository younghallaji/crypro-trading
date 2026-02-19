<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(4, 100, 100000);

        return [
            'user_id'        => User::factory(),
            'wallet_id'      => Wallet::factory(),
            'type'           => TransactionType::DEPOSIT->value,
            'amount'         => $amount,
            'balance_before' => 0,
            'balance_after'  => $amount,
            'description'    => 'Test transaction',
            'reference'      => 'TXN-' . Str::uuid(),
            'metadata'       => null,
        ];
    }
}
