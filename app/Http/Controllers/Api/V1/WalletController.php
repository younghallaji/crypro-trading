<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Wallet\DepositRequest;
use App\Http\Requests\Api\V1\Wallet\WithdrawRequest;
use App\Http\Resources\Api\V1\TransactionResource;
use App\Http\Resources\Api\V1\WalletResource;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->walletService->getWallet($request->user());

        return response()->json([
            'data' => new WalletResource($wallet),
        ]);
    }

    public function deposit(DepositRequest $request): JsonResponse
    {
        $result = $this->walletService->deposit(
            $request->user(),
            $request->validated('amount'),
        );

        return response()->json([
            'data' => [
                'wallet'      => new WalletResource($result['wallet']),
                'transaction' => new TransactionResource($result['transaction']),
            ],
        ]);
    }

    public function withdraw(WithdrawRequest $request): JsonResponse
    {
        $result = $this->walletService->withdraw(
            $request->user(),
            $request->validated('amount'),
        );

        return response()->json([
            'data' => [
                'wallet'      => new WalletResource($result['wallet']),
                'transaction' => new TransactionResource($result['transaction']),
            ],
        ]);
    }
}
