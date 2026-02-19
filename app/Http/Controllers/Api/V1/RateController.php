<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CryptoCurrency;
use App\Exceptions\InvalidCryptoCurrencyException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RateResource;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;

class RateController extends Controller
{
    public function __construct(
        private readonly ExchangeRateService $rateService,
    ) {}

    public function index(): JsonResponse
    {
        $rates = $this->rateService->getRates();

        $resources = array_map(
            fn ($rate) => (new RateResource($rate))->resolve(),
            $rates->all()
        );

        return response()->json(['data' => $resources]);
    }

    public function show(string $currency): JsonResponse
    {
        $currency = strtoupper($currency);
        $crypto = CryptoCurrency::tryFrom($currency);

        if (! $crypto) {
            throw new InvalidCryptoCurrencyException($currency);
        }

        $rate = $this->rateService->getRateFor($crypto);

        return response()->json([
            'data' => (new RateResource($rate))->resolve(),
        ]);
    }
}
