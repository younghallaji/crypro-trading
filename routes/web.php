<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name'          => 'PGold API',
        'description'   => 'Cryptocurrency trading REST API for buying and selling BTC, ETH, and USDT with Nigerian Naira (NGN).',
        'version'       => '1.0.0',
        'documentation' => url('/docs/api'),
        'endpoints'     => url('/api/v1'),
    ]);
});
