<?php

namespace Database\Factories;

use App\Enums\CryptoCurrency;
use App\Models\CryptoWallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CryptoWallet>
 */
class CryptoWalletFactory extends Factory
{
    protected $model = CryptoWallet::class;

    public function definition(): array
    {
        return [
            'user_id'         => User::factory(),
            'crypto_currency' => fake()->randomElement(CryptoCurrency::cases())->value,
            'balance'         => 0,
        ];
    }

    public function withBalance(float $amount): static
    {
        return $this->state(fn () => ['balance' => $amount]);
    }

    public function forCurrency(CryptoCurrency $currency): static
    {
        return $this->state(fn () => ['crypto_currency' => $currency->value]);
    }
}
