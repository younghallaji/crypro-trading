<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Transaction\ListTransactionsRequest;
use App\Http\Resources\Api\V1\TransactionResource;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function index(ListTransactionsRequest $request): JsonResponse
    {
        $query = $request->user()->transactions()->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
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
            TransactionResource::collection($transactions)->response()->getData(true)
        );
    }
}
