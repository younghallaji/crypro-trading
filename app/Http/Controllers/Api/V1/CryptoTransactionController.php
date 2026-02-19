<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Transaction\ListCryptoTransactionsRequest;
use App\Http\Resources\Api\V1\CryptoTransactionResource;
use Illuminate\Http\JsonResponse;

class CryptoTransactionController extends Controller
{
    public function index(ListCryptoTransactionsRequest $request): JsonResponse
    {
        $query = $request->user()->cryptoTransactions()->latest();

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
        $transactions = $query->paginate($perPage);

        return response()->json(
            CryptoTransactionResource::collection($transactions)->response()->getData(true)
        );
    }
}
