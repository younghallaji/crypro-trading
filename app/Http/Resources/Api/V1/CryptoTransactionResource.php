<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CryptoTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'reference'       => $this->reference,
            'type'            => $this->type,
            'crypto_currency' => $this->crypto_currency,
            'amount'          => $this->amount,
            'balance_before'  => $this->balance_before,
            'balance_after'   => $this->balance_after,
            'description'     => $this->description,
            'metadata'        => $this->metadata,
            'created_at'      => $this->created_at,
        ];
    }
}
