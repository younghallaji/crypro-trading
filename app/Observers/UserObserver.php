<?php

namespace App\Observers;

use App\Enums\CryptoCurrency;
use App\Models\User;

class UserObserver
{
    public function created(User $user): void
    {
        $user->wallet()->create(['balance' => 0]);

        foreach (CryptoCurrency::cases() as $crypto) {
            $user->cryptoWallets()->create([
                'crypto_currency' => $crypto->value,
                'balance'         => 0,
            ]);
        }
    }
}
