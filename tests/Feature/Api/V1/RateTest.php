<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\MocksCoinGecko;

class RateTest extends TestCase
{
    use RefreshDatabase, MocksCoinGecko;

    public function test_can_fetch_all_rates(): void
    {
        $this->mockCoinGeckoSuccess();

        $response = $this->getJson('/api/v1/rates');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'crypto',
                        'usd_price',
                        'ngn_price',
                        'usd_ngn_rate',
                        'buy_rate',
                        'sell_rate',
                        'buy_fee_percentage',
                        'sell_fee_percentage',
                        'source',
                        'fetched_at',
                    ],
                ],
            ]);
    }

    public function test_can_fetch_single_crypto_rate(): void
    {
        $this->mockCoinGeckoSuccess();

        $response = $this->getJson('/api/v1/rates/btc');

        $response->assertOk()
            ->assertJsonPath('data.crypto', 'BTC')
            ->assertJsonPath('data.source', 'coingecko');
    }

    public function test_rates_include_buy_and_sell_effective_rates(): void
    {
        $this->mockCoinGeckoSuccess();

        $response = $this->getJson('/api/v1/rates/btc');

        $data = $response->json('data');

        // Buy rate should be higher than NGN price (includes fee)
        $this->assertGreaterThan((float) $data['ngn_price'], (float) $data['buy_rate']);
        // Sell rate should be lower than NGN price (deducts fee)
        $this->assertLessThan((float) $data['ngn_price'], (float) $data['sell_rate']);
    }

    public function test_invalid_crypto_returns_422(): void
    {
        $response = $this->getJson('/api/v1/rates/DOGE');

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'INVALID_CRYPTOCURRENCY');
    }

    public function test_rates_endpoint_is_public(): void
    {
        $this->mockCoinGeckoSuccess();

        // No authentication required
        $response = $this->getJson('/api/v1/rates');

        $response->assertOk();
    }
}
