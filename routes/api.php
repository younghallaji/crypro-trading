<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CryptoTransactionController;
use App\Http\Controllers\Api\V1\CryptoWalletController;
use App\Http\Controllers\Api\V1\RateController;
use App\Http\Controllers\Api\V1\TradeController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

$apiInfo = fn () => response()->json([
    'name'          => 'PGold API',
    'description'   => 'Cryptocurrency trading REST API for buying and selling BTC, ETH, and USDT with Nigerian Naira (NGN).',
    'version'       => '1.0.0',
    'documentation' => url('/docs/api'),
    'endpoints'     => [
        'auth'              => url('/api/v1/auth'),
        'wallet'            => url('/api/v1/wallet'),
        'crypto_wallets'    => url('/api/v1/crypto-wallets'),
        'rates'             => url('/api/v1/rates'),
        'trades'            => url('/api/v1/trades'),
        'transactions'      => url('/api/v1/transactions'),
        'crypto_transactions' => url('/api/v1/crypto-transactions'),
    ],
]);

Route::get('/', $apiInfo);
Route::get('/v1', $apiInfo);

Route::prefix('v1')->group(function () {

    // Public routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::get('rates', [RateController::class, 'index']);
    Route::get('rates/{currency}', [RateController::class, 'show']);

    // Protected routes (all authenticated users)
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('user', [AuthController::class, 'user']);
            Route::post('email/verify', [AuthController::class, 'verifyEmail']);
            Route::post('email/resend', [AuthController::class, 'resendVerification']);
        });

        // Read-only (accessible to verified and unverified users)
        Route::get('wallet', [WalletController::class, 'show']);
        Route::get('crypto-wallets', [CryptoWalletController::class, 'index']);
        Route::get('crypto-wallets/{currency}', [CryptoWalletController::class, 'show']);
        Route::get('trades', [TradeController::class, 'index']);
        Route::get('trades/{reference}', [TradeController::class, 'show']);
        Route::get('transactions', [TransactionController::class, 'index']);
        Route::get('crypto-transactions', [CryptoTransactionController::class, 'index']);

        // Transactional (verified users only)
        Route::middleware('verified')->group(function () {
            Route::post('wallet/deposit', [WalletController::class, 'deposit']);
            Route::post('wallet/withdraw', [WalletController::class, 'withdraw']);

            Route::middleware('throttle:trades')->group(function () {
                Route::post('trades/buy', [TradeController::class, 'buy']);
                Route::post('trades/sell', [TradeController::class, 'sell']);
            });
        });
    });
});
