<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletService
{
    public function getWallet(User $user): Wallet
    {
        return $user->wallet()->first();
    }

    public function deposit(User $user, float $amount, ?string $description = null): array
    {
        return DB::transaction(function () use ($user, $amount, $description) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            $balanceBefore = $wallet->balance;
            $wallet->balance = bcadd($wallet->balance, (string) $amount, 4);
            $wallet->save();

            $transaction = Transaction::create([
                'user_id'        => $user->id,
                'wallet_id'      => $wallet->id,
                'type'           => TransactionType::DEPOSIT->value,
                'amount'         => $amount,
                'balance_before' => $balanceBefore,
                'balance_after'  => $wallet->balance,
                'description'    => $description ?? 'Naira deposit',
                'reference'      => 'TXN-' . Str::uuid(),
            ]);

            return [
                'wallet'      => $wallet->fresh(),
                'transaction' => $transaction,
            ];
        });
    }

    public function withdraw(User $user, float $amount, ?string $description = null): array
    {
        return DB::transaction(function () use ($user, $amount, $description) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            if (bccomp($wallet->balance, (string) $amount, 4) < 0) {
                throw new InsufficientBalanceException();
            }

            $balanceBefore = $wallet->balance;
            $wallet->balance = bcsub($wallet->balance, (string) $amount, 4);
            $wallet->save();

            $transaction = Transaction::create([
                'user_id'        => $user->id,
                'wallet_id'      => $wallet->id,
                'type'           => TransactionType::WITHDRAWAL->value,
                'amount'         => $amount,
                'balance_before' => $balanceBefore,
                'balance_after'  => $wallet->balance,
                'description'    => $description ?? 'Naira withdrawal',
                'reference'      => 'TXN-' . Str::uuid(),
            ]);

            return [
                'wallet'      => $wallet->fresh(),
                'transaction' => $transaction,
            ];
        });
    }

    public function debit(Wallet $wallet, float $amount, TransactionType $type, string $description, ?array $metadata = null): Transaction
    {
        if (bccomp($wallet->balance, (string) $amount, 4) < 0) {
            throw new InsufficientBalanceException();
        }

        $balanceBefore = $wallet->balance;
        $wallet->balance = bcsub($wallet->balance, (string) $amount, 4);
        $wallet->save();

        return Transaction::create([
            'user_id'        => $wallet->user_id,
            'wallet_id'      => $wallet->id,
            'type'           => $type->value,
            'amount'         => $amount,
            'balance_before' => $balanceBefore,
            'balance_after'  => $wallet->balance,
            'description'    => $description,
            'reference'      => 'TXN-' . Str::uuid(),
            'metadata'       => $metadata,
        ]);
    }

    public function credit(Wallet $wallet, float $amount, TransactionType $type, string $description, ?array $metadata = null): Transaction
    {
        $balanceBefore = $wallet->balance;
        $wallet->balance = bcadd($wallet->balance, (string) $amount, 4);
        $wallet->save();

        return Transaction::create([
            'user_id'        => $wallet->user_id,
            'wallet_id'      => $wallet->id,
            'type'           => $type->value,
            'amount'         => $amount,
            'balance_before' => $balanceBefore,
            'balance_after'  => $wallet->balance,
            'description'    => $description,
            'reference'      => 'TXN-' . Str::uuid(),
            'metadata'       => $metadata,
        ]);
    }
}
