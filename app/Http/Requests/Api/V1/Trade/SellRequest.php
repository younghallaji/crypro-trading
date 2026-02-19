<?php

namespace App\Http\Requests\Api\V1\Trade;

use Illuminate\Foundation\Http\FormRequest;

class SellRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $supported = implode(',', config('trading.supported_cryptos'));

        return [
            'crypto_currency' => ['required', 'string', "in:{$supported}"],
            'amount'          => ['required', 'numeric', 'gt:0'],
        ];
    }
}
