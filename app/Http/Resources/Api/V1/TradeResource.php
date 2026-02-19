<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'reference'       => $this->reference,
            'type'            => $this->type,
            'crypto_currency' => $this->crypto_currency,
            'crypto_amount'   => $this->crypto_amount,
            'rate'            => $this->rate,
            'naira_amount'    => $this->naira_amount,
            'fee_percentage'  => $this->fee_percentage,
            'fee_amount'      => $this->fee_amount,
            'net_amount'      => $this->net_amount,
            'status'          => $this->status,
            'rate_source'     => $this->rate_source,
            'created_at'      => $this->created_at,
        ];
    }
}
