<?php

namespace App\Services;

use App\Enums\CryptoTransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\CryptoTransaction;
use App\Models\CryptoWallet;
use Illuminate\Support\Str;

class CryptoWalletService
{
    public function credit(CryptoWallet $wallet, float $amount, CryptoTransactionType $type, string $description, ?array $metadata = null): CryptoTransaction
    {
        $balanceBefore = $wallet->balance;
        $wallet->balance = bcadd($wallet->balance, (string) $amount, 8);
        $wallet->save();

        return CryptoTransaction::create([
            'user_id'          => $wallet->user_id,
            'crypto_wallet_id' => $wallet->id,
            'type'             => $type->value,
            'crypto_currency'  => $wallet->crypto_currency->value,
            'amount'           => $amount,
            'balance_before'   => $balanceBefore,
            'balance_after'    => $wallet->balance,
            'description'      => $description,
            'reference'        => 'CTX-' . Str::uuid(),
            'metadata'         => $metadata,
        ]);
    }

    public function debit(CryptoWallet $wallet, float $amount, CryptoTransactionType $type, string $description, ?array $metadata = null): CryptoTransaction
    {
        if (bccomp($wallet->balance, (string) $amount, 8) < 0) {
            throw new InsufficientBalanceException('Insufficient crypto balance to complete this transaction.');
        }

        $balanceBefore = $wallet->balance;
        $wallet->balance = bcsub($wallet->balance, (string) $amount, 8);
        $wallet->save();

        return CryptoTransaction::create([
            'user_id'          => $wallet->user_id,
            'crypto_wallet_id' => $wallet->id,
            'type'             => $type->value,
            'crypto_currency'  => $wallet->crypto_currency->value,
            'amount'           => $amount,
            'balance_before'   => $balanceBefore,
            'balance_after'    => $wallet->balance,
            'description'      => $description,
            'reference'        => 'CTX-' . Str::uuid(),
            'metadata'         => $metadata,
        ]);
    }
}
