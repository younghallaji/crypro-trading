<?php

namespace Tests\Unit\Services;

use App\Enums\CryptoCurrency;
use App\Exceptions\RatesUnavailableException;
use App\Models\ExchangeRate;
use App\Services\ExchangeRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use Tests\Traits\MocksCoinGecko;

class ExchangeRateServiceTest extends TestCase
{
    use RefreshDatabase, MocksCoinGecko;

    private ExchangeRateService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ExchangeRateService();
    }

    public function test_rates_fetched_from_coingecko(): void
    {
        $this->mockCoinGeckoSuccess();

        $rates = $this->service->getRates();

        $btc = $rates->forCrypto('BTC');
        $this->assertNotNull($btc);
        $this->assertEquals('BTC', $btc->crypto);
        $this->assertEquals('65000', $btc->usdPrice);
        $this->assertEquals('coingecko', $btc->source);
    }

    public function test_rates_returned_from_cache(): void
    {
        $this->mockCoinGeckoSuccess();

        // First call - fetches from API
        $this->service->getRates();

        // Second call - should come from cache (no HTTP call)
        $rates = $this->service->getRates();

        $this->assertNotNull($rates->forCrypto('BTC'));
    }

    public function test_falls_back_to_database_when_api_fails(): void
    {
        // Seed the database with recent rates
        ExchangeRate::create([
            'crypto_currency' => 'BTC',
            'usd_price'       => 64000,
            'ngn_price'       => 96000000,
            'usd_ngn_rate'    => 1500,
            'source'          => 'coingecko',
            'fetched_at'      => now(),
        ]);

        ExchangeRate::create([
            'crypto_currency' => 'ETH',
            'usd_price'       => 3400,
            'ngn_price'       => 5100000,
            'usd_ngn_rate'    => 1500,
            'source'          => 'coingecko',
            'fetched_at'      => now(),
        ]);

        ExchangeRate::create([
            'crypto_currency' => 'USDT',
            'usd_price'       => 1,
            'ngn_price'       => 1500,
            'usd_ngn_rate'    => 1500,
            'source'          => 'coingecko',
            'fetched_at'      => now(),
        ]);

        $this->mockCoinGeckoFailure();
        Cache::flush();

        $rates = $this->service->getRates();

        $btc = $rates->forCrypto('BTC');
        $this->assertNotNull($btc);
        $this->assertEquals('database_fallback', $btc->source);
    }

    public function test_rejects_stale_database_rates(): void
    {
        // Seed with old rates (beyond stale threshold)
        ExchangeRate::create([
            'crypto_currency' => 'BTC',
            'usd_price'       => 64000,
            'ngn_price'       => 96000000,
            'usd_ngn_rate'    => 1500,
            'source'          => 'coingecko',
            'fetched_at'      => now()->subSeconds(700), // Beyond 600s threshold
        ]);

        $this->mockCoinGeckoFailure();
        Cache::flush();

        $this->expectException(RatesUnavailableException::class);
        $this->service->getRates();
    }

    public function test_get_rate_for_specific_crypto(): void
    {
        $this->mockCoinGeckoSuccess();

        $rate = $this->service->getRateFor(CryptoCurrency::ETH);

        $this->assertEquals('ETH', $rate->crypto);
        $this->assertEquals('3500', $rate->usdPrice);
    }
}
