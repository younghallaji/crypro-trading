<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CryptoTransactionController;
use App\Http\Controllers\Api\V1\CryptoWalletController;
use App\Http\Controllers\Api\V1\RateController;
use App\Http\Controllers\Api\V1\TradeController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Public routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::get('rates', [RateController::class, 'index']);
    Route::get('rates/{currency}', [RateController::class, 'show']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('user', [AuthController::class, 'user']);
        });

        // Wallet
        Route::get('wallet', [WalletController::class, 'show']);
        Route::post('wallet/deposit', [WalletController::class, 'deposit']);
        Route::post('wallet/withdraw', [WalletController::class, 'withdraw']);

        // Crypto Wallets
        Route::get('crypto-wallets', [CryptoWalletController::class, 'index']);
        Route::get('crypto-wallets/{currency}', [CryptoWalletController::class, 'show']);

        // Trading
        Route::middleware('throttle:trades')->group(function () {
            Route::post('trades/buy', [TradeController::class, 'buy']);
            Route::post('trades/sell', [TradeController::class, 'sell']);
        });
        Route::get('trades', [TradeController::class, 'index']);
        Route::get('trades/{reference}', [TradeController::class, 'show']);

        // Transactions
        Route::get('transactions', [TransactionController::class, 'index']);
        Route::get('crypto-transactions', [CryptoTransactionController::class, 'index']);
    });
});
