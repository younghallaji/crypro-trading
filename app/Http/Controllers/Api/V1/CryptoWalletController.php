<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CryptoWalletResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CryptoWalletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $wallets = $request->user()->cryptoWallets;

        return response()->json([
            'data' => CryptoWalletResource::collection($wallets),
        ]);
    }

    public function show(Request $request, string $currency): JsonResponse
    {
        $currency = strtoupper($currency);

        $wallet = $request->user()
            ->cryptoWallets()
            ->where('crypto_currency', $currency)
            ->first();

        if (! $wallet) {
            return response()->json([
                'message' => 'Crypto wallet not found.',
            ], 404);
        }

        return response()->json([
            'data' => new CryptoWalletResource($wallet),
        ]);
    }
}
