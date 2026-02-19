<?php

namespace Database\Factories;

use App\Enums\CryptoCurrency;
use App\Enums\TradeStatus;
use App\Enums\TradeType;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trade>
 */
class TradeFactory extends Factory
{
    protected $model = Trade::class;

    public function definition(): array
    {
        $cryptoAmount = fake()->randomFloat(8, 0.001, 1);
        $rate = fake()->randomFloat(4, 50000000, 100000000);
        $nairaAmount = round($cryptoAmount * $rate, 4);
        $feePercentage = 1.5;
        $feeAmount = round($nairaAmount * $feePercentage / 100, 4);

        return [
            'user_id'               => User::factory(),
            'reference'             => 'TRD-' . Str::uuid(),
            'type'                  => TradeType::BUY->value,
            'crypto_currency'       => CryptoCurrency::BTC->value,
            'crypto_amount'         => $cryptoAmount,
            'rate'                  => $rate,
            'naira_amount'          => $nairaAmount,
            'fee_percentage'        => $feePercentage,
            'fee_amount'            => $feeAmount,
            'net_amount'            => $nairaAmount + $feeAmount,
            'status'                => TradeStatus::COMPLETED->value,
            'transaction_id'        => null,
            'crypto_transaction_id' => null,
            'rate_source'           => 'coingecko',
            'usd_rate'              => fake()->randomFloat(8, 30000, 70000),
            'usd_ngn_rate'          => fake()->randomFloat(4, 1400, 1600),
        ];
    }

    public function sell(): static
    {
        return $this->state(function (array $attributes) {
            $netAmount = $attributes['naira_amount'] - $attributes['fee_amount'];
            return [
                'type'       => TradeType::SELL->value,
                'net_amount' => $netAmount,
            ];
        });
    }
}
