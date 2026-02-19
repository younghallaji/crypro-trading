<?php

namespace Database\Factories;

use App\Enums\CryptoCurrency;
use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    protected $model = ExchangeRate::class;

    public function definition(): array
    {
        $usdNgnRate = 1500;
        $usdPrice = fake()->randomFloat(8, 30000, 70000);

        return [
            'crypto_currency' => CryptoCurrency::BTC->value,
            'usd_price'       => $usdPrice,
            'ngn_price'       => round($usdPrice * $usdNgnRate, 4),
            'usd_ngn_rate'    => $usdNgnRate,
            'source'          => 'coingecko',
            'fetched_at'      => now(),
        ];
    }
}
