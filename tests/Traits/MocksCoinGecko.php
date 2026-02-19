<?php

namespace Tests\Traits;

use Illuminate\Support\Facades\Http;

trait MocksCoinGecko
{
    protected function mockCoinGeckoSuccess(): void
    {
        Http::fake([
            '*/simple/price*' => Http::response([
                'bitcoin'  => ['usd' => 65000, 'ngn' => 97500000],
                'ethereum' => ['usd' => 3500, 'ngn' => 5250000],
                'tether'   => ['usd' => 1, 'ngn' => 1500],
            ], 200),
        ]);
    }

    protected function mockCoinGeckoFailure(): void
    {
        Http::fake([
            '*/simple/price*' => Http::response(null, 500),
        ]);
    }

    protected function mockCoinGeckoRateLimit(): void
    {
        Http::fake([
            '*/simple/price*' => Http::response(['status' => ['error_code' => 429]], 429),
        ]);
    }
}
