<?php

namespace App\Http\Requests\Api\V1\Transaction;

use App\Enums\CryptoTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCryptoTransactionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $supportedCryptos = config('trading.supported_cryptos');

        return [
            'type'            => ['nullable', 'string', Rule::in(array_column(CryptoTransactionType::cases(), 'value'))],
            'crypto_currency' => ['nullable', 'string', Rule::in($supportedCryptos)],
            'date_from'       => ['nullable', 'date'],
            'date_to'         => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page'        => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
