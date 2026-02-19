<?php

namespace Database\Factories;

use App\Enums\CryptoTransactionType;
use App\Enums\CryptoCurrency;
use App\Models\CryptoTransaction;
use App\Models\CryptoWallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CryptoTransaction>
 */
class CryptoTransactionFactory extends Factory
{
    protected $model = CryptoTransaction::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(8, 0.0001, 1);

        return [
            'user_id'          => User::factory(),
            'crypto_wallet_id' => CryptoWallet::factory(),
            'type'             => CryptoTransactionType::TRADE_CREDIT->value,
            'crypto_currency'  => CryptoCurrency::BTC->value,
            'amount'           => $amount,
            'balance_before'   => 0,
            'balance_after'    => $amount,
            'description'      => 'Test crypto transaction',
            'reference'        => 'CTX-' . Str::uuid(),
            'metadata'         => null,
        ];
    }
}
