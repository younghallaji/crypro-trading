<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'balance'    => $this->balance,
            'currency'   => 'NGN',
            'updated_at' => $this->updated_at,
        ];
    }
}
