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
        $minNgn = config('trading.minimum_amounts.trade_ngn');

        return [
            'crypto_currency' => ['required', 'string', "in:{$supported}"],
            'amount'          => ['required', 'numeric', "min:{$minNgn}"],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'The minimum trade amount is NGN :min.',
        ];
    }
}
