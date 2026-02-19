<?php

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidCryptoCurrencyException;
use App\Exceptions\MinimumAmountException;
use App\Exceptions\RatesUnavailableException;
use App\Exceptions\TradeFailedException;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);
        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (InsufficientBalanceException $e, Request $request) {
            return response()->json([
                'message'    => $e->getMessage(),
                'error_code' => 'INSUFFICIENT_BALANCE',
            ], 422);
        });

        $exceptions->render(function (RatesUnavailableException $e, Request $request) {
            return response()->json([
                'message'    => $e->getMessage(),
                'error_code' => 'RATES_UNAVAILABLE',
            ], 503);
        });

        $exceptions->render(function (InvalidCryptoCurrencyException $e, Request $request) {
            return response()->json([
                'message'    => $e->getMessage(),
                'error_code' => 'INVALID_CRYPTOCURRENCY',
            ], 422);
        });

        $exceptions->render(function (MinimumAmountException $e, Request $request) {
            return response()->json([
                'message'    => $e->getMessage(),
                'error_code' => 'MINIMUM_AMOUNT',
            ], 422);
        });

        $exceptions->render(function (TradeFailedException $e, Request $request) {
            return response()->json([
                'message'    => $e->getMessage(),
                'error_code' => 'TRADE_FAILED',
            ], 500);
        });
    })->create();
