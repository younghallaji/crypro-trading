<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CryptoWalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'crypto_currency' => $this->crypto_currency,
            'balance'         => $this->balance,
            'updated_at'      => $this->updated_at,
        ];
    }
}
