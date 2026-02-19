<?php

namespace App\Http\Resources\Api\V1;

use App\DTOs\Trading\CryptoRateDTO;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RateResource extends JsonResource
{
    public function __construct(private readonly CryptoRateDTO $rate)
    {
        parent::__construct($rate);
    }

    public function toArray(Request $request): array
    {
        $feeService = app(FeeService::class);

        $buyFee = $feeService->getBuyFeePercentage();
        $sellFee = $feeService->getSellFeePercentage();

        $buyRate = bcadd(
            $this->rate->ngnPrice,
            bcmul(bcdiv($this->rate->ngnPrice, '100', 8), $buyFee, 4),
            4
        );

        $sellRate = bcsub(
            $this->rate->ngnPrice,
            bcmul(bcdiv($this->rate->ngnPrice, '100', 8), $sellFee, 4),
            4
        );

        return [
            'crypto'              => $this->rate->crypto,
            'usd_price'           => $this->rate->usdPrice,
            'ngn_price'           => $this->rate->ngnPrice,
            'usd_ngn_rate'        => $this->rate->usdNgnRate,
            'buy_rate'            => $buyRate,
            'sell_rate'           => $sellRate,
            'buy_fee_percentage'  => $buyFee,
            'sell_fee_percentage' => $sellFee,
            'source'              => $this->rate->source,
            'fetched_at'          => $this->rate->fetchedAt->toIso8601String(),
        ];
    }
}
