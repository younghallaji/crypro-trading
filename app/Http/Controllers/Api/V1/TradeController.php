<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CryptoCurrency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Trade\BuyRequest;
use App\Http\Requests\Api\V1\Trade\ListTradesRequest;
use App\Http\Requests\Api\V1\Trade\SellRequest;
use App\Http\Resources\Api\V1\TradeResource;
use App\Services\TradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TradeController extends Controller
{
    public function __construct(
        private readonly TradingService $tradingService,
    ) {}

    public function buy(BuyRequest $request): JsonResponse
    {
        $crypto = CryptoCurrency::from($request->validated('crypto_currency'));

        $trade = $this->tradingService->executeBuy(
            $request->user(),
            $crypto,
            number_format($request->validated('amount'), 4, '.', ''),
        );

        return response()->json([
            'data' => new TradeResource($trade),
        ], 201);
    }

    public function sell(SellRequest $request): JsonResponse
    {
        $crypto = CryptoCurrency::from($request->validated('crypto_currency'));

        $trade = $this->tradingService->executeSell(
            $request->user(),
            $crypto,
            number_format($request->validated('amount'), 4, '.', ''),
        );

        return response()->json([
            'data' => new TradeResource($trade),
        ], 201);
    }

    public function index(ListTradesRequest $request): JsonResponse
    {
        $query = $request->user()->trades()->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('crypto_currency')) {
            $query->where('crypto_currency', $request->input('crypto_currency'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 20);
        $trades = $query->paginate($perPage);

        return response()->json(
            TradeResource::collection($trades)->response()->getData(true)
        );
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $trade = $request->user()->trades()->where('reference', $reference)->first();

        if (! $trade) {
            return response()->json([
                'message' => 'Trade not found.',
            ], 404);
        }

        return response()->json([
            'data' => new TradeResource($trade),
        ]);
    }
}
