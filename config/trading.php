<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trading Fees (percentage)
    |--------------------------------------------------------------------------
    */
    'fees' => [
        'buy'  => env('TRADING_FEE_BUY', 1.5),
        'sell' => env('TRADING_FEE_SELL', 1.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Minimum Transaction Amounts
    |--------------------------------------------------------------------------
    */
    'minimum_amounts' => [
        'trade_ngn' => env('TRADING_MIN_NGN', 1000.00),
        'BTC'       => '0.00001000',
        'ETH'       => '0.00100000',
        'USDT'      => '1.00000000',
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Cryptocurrencies
    |--------------------------------------------------------------------------
    */
    'supported_cryptos' => ['BTC', 'ETH', 'USDT'],

    /*
    |--------------------------------------------------------------------------
    | CoinGecko API Configuration
    |--------------------------------------------------------------------------
    */
    'coingecko' => [
        'base_url'      => env('COINGECKO_BASE_URL', 'https://api.coingecko.com/api/v3'),
        'cache_ttl'     => env('COINGECKO_CACHE_TTL', 60),
        'stale_threshold' => env('COINGECKO_STALE_THRESHOLD', 600),
        'timeout'       => env('COINGECKO_TIMEOUT', 10),
        'retry_times'   => env('COINGECKO_RETRY_TIMES', 3),
        'retry_sleep_ms' => env('COINGECKO_RETRY_SLEEP_MS', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | CoinGecko Coin IDs Mapping
    |--------------------------------------------------------------------------
    */
    'coingecko_ids' => [
        'BTC'  => 'bitcoin',
        'ETH'  => 'ethereum',
        'USDT' => 'tether',
    ],

];
