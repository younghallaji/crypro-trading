<?php

namespace App\Services;

use App\Enums\CryptoTransactionType;
use App\Enums\LedgerEntryType;
use App\Enums\TradeStatus;
use App\Enums\TradeType;
use App\Enums\TransactionType;
use App\Enums\CryptoCurrency;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\MinimumAmountException;
use App\Models\CryptoWallet;
use App\Models\PlatformLedgerEntry;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TradingService
{
    public function __construct(
        private readonly ExchangeRateService $rateService,
        private readonly FeeService $feeService,
        private readonly WalletService $walletService,
        private readonly CryptoWalletService $cryptoWalletService,
    ) {}

    public function executeBuy(User $user, CryptoCurrency $crypto, string $nairaAmount): Trade
    {
        $rate = $this->rateService->getRateFor($crypto);

        return DB::transaction(function () use ($user, $crypto, $nairaAmount, $rate) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            $cryptoWallet = CryptoWallet::where('user_id', $user->id)
                ->where('crypto_currency', $crypto->value)
                ->lockForUpdate()
                ->first();

            // Calculate: user spends nairaAmount total (inclusive of fee)
            $feePercentage = $this->feeService->getBuyFeePercentage();
            $feeDivisor = bcadd('1', bcdiv($feePercentage, '100', 8), 8);
            $grossNaira = bcdiv($nairaAmount, $feeDivisor, 4);
            $feeAmount = bcsub($nairaAmount, $grossNaira, 4);
            $cryptoAmount = bcdiv($grossNaira, $rate->ngnPrice, 8);

            // Validate minimum crypto amount
            $this->validateMinimumCryptoAmount($crypto, $cryptoAmount);

            // Validate balance
            if (bccomp($wallet->balance, $nairaAmount, 4) < 0) {
                throw new InsufficientBalanceException(
                    "Insufficient Naira balance. Required: NGN {$nairaAmount}, Available: NGN {$wallet->balance}"
                );
            }

            // Execute: Debit Naira
            $nairaTransaction = $this->walletService->debit(
                $wallet,
                (float) $nairaAmount,
                TransactionType::TRADE_DEBIT,
                "Buy {$cryptoAmount} {$crypto->value} at NGN {$rate->ngnPrice}",
            );

            // Execute: Credit Crypto
            $cryptoTransaction = $this->cryptoWalletService->credit(
                $cryptoWallet,
                (float) $cryptoAmount,
                CryptoTransactionType::TRADE_CREDIT,
                "Bought {$cryptoAmount} {$crypto->value}",
            );

            // Create Trade record
            $trade = Trade::create([
                'user_id'               => $user->id,
                'reference'             => 'TRD-' . Str::uuid(),
                'type'                  => TradeType::BUY->value,
                'crypto_currency'       => $crypto->value,
                'crypto_amount'         => $cryptoAmount,
                'rate'                  => $rate->ngnPrice,
                'naira_amount'          => $grossNaira,
                'fee_percentage'        => $feePercentage,
                'fee_amount'            => $feeAmount,
                'net_amount'            => $nairaAmount,
                'status'                => TradeStatus::COMPLETED->value,
                'transaction_id'        => $nairaTransaction->id,
                'crypto_transaction_id' => $cryptoTransaction->id,
                'rate_source'           => $rate->source,
                'usd_rate'              => $rate->usdPrice,
                'usd_ngn_rate'          => $rate->usdNgnRate,
            ]);

            // Record fee revenue
            PlatformLedgerEntry::create([
                'trade_id'    => $trade->id,
                'type'        => LedgerEntryType::FEE_REVENUE->value,
                'amount'      => $feeAmount,
                'currency'    => 'NGN',
                'description' => "Fee from BUY {$cryptoAmount} {$crypto->value}",
                'reference'   => 'FEE-' . Str::uuid(),
            ]);

            return $trade;
        });
    }

    public function executeSell(User $user, CryptoCurrency $crypto, string $nairaAmount): Trade
    {
        $rate = $this->rateService->getRateFor($crypto);

        return DB::transaction(function () use ($user, $crypto, $nairaAmount, $rate) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            $cryptoWallet = CryptoWallet::where('user_id', $user->id)
                ->where('crypto_currency', $crypto->value)
                ->lockForUpdate()
                ->first();

            // Calculate: user receives nairaAmount (after fee deduction)
            $feePercentage = $this->feeService->getSellFeePercentage();
            $feeDivisor = bcsub('1', bcdiv($feePercentage, '100', 8), 8);
            $grossNaira = bcdiv($nairaAmount, $feeDivisor, 4);
            $feeAmount = bcsub($grossNaira, $nairaAmount, 4);
            $cryptoAmount = bcdiv($grossNaira, $rate->ngnPrice, 8);

            // Validate minimum crypto amount
            $this->validateMinimumCryptoAmount($crypto, $cryptoAmount);

            // Validate crypto balance
            if (bccomp($cryptoWallet->balance, $cryptoAmount, 8) < 0) {
                throw new InsufficientBalanceException(
                    "Insufficient {$crypto->value} balance. Required: {$cryptoAmount}, Available: {$cryptoWallet->balance}"
                );
            }

            // Execute: Debit Crypto
            $cryptoTransaction = $this->cryptoWalletService->debit(
                $cryptoWallet,
                (float) $cryptoAmount,
                CryptoTransactionType::TRADE_DEBIT,
                "Sold {$cryptoAmount} {$crypto->value}",
            );

            // Execute: Credit Naira
            $nairaTransaction = $this->walletService->credit(
                $wallet,
                (float) $nairaAmount,
                TransactionType::TRADE_CREDIT,
                "Sell {$cryptoAmount} {$crypto->value} at NGN {$rate->ngnPrice}",
            );

            // Create Trade record
            $trade = Trade::create([
                'user_id'               => $user->id,
                'reference'             => 'TRD-' . Str::uuid(),
                'type'                  => TradeType::SELL->value,
                'crypto_currency'       => $crypto->value,
                'crypto_amount'         => $cryptoAmount,
                'rate'                  => $rate->ngnPrice,
                'naira_amount'          => $grossNaira,
                'fee_percentage'        => $feePercentage,
                'fee_amount'            => $feeAmount,
                'net_amount'            => $nairaAmount,
                'status'                => TradeStatus::COMPLETED->value,
                'transaction_id'        => $nairaTransaction->id,
                'crypto_transaction_id' => $cryptoTransaction->id,
                'rate_source'           => $rate->source,
                'usd_rate'              => $rate->usdPrice,
                'usd_ngn_rate'          => $rate->usdNgnRate,
            ]);

            // Record fee revenue
            PlatformLedgerEntry::create([
                'trade_id'    => $trade->id,
                'type'        => LedgerEntryType::FEE_REVENUE->value,
                'amount'      => $feeAmount,
                'currency'    => 'NGN',
                'description' => "Fee from SELL {$cryptoAmount} {$crypto->value}",
                'reference'   => 'FEE-' . Str::uuid(),
            ]);

            return $trade;
        });
    }

    private function validateMinimumCryptoAmount(CryptoCurrency $crypto, string $amount): void
    {
        $minimum = $crypto->minimumAmount();

        if (bccomp($amount, $minimum, 8) < 0) {
            throw new MinimumAmountException(
                "Trade amount too small. The resulting {$crypto->value} amount ({$amount}) is below the minimum of {$minimum}."
            );
        }
    }
}
