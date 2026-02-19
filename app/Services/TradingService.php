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
use App\Exceptions\TradeFailedException;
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

    public function executeBuy(User $user, CryptoCurrency $crypto, string $amount): Trade
    {
        $this->validateMinimumCryptoAmount($crypto, $amount);

        $rate = $this->rateService->getRateFor($crypto);

        return DB::transaction(function () use ($user, $crypto, $amount, $rate) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            $cryptoWallet = CryptoWallet::where('user_id', $user->id)
                ->where('crypto_currency', $crypto->value)
                ->lockForUpdate()
                ->first();

            // Calculate amounts
            $grossNaira = bcmul($amount, $rate->ngnPrice, 4);
            $feePercentage = $this->feeService->getBuyFeePercentage();
            $feeAmount = $this->feeService->calculateFee($grossNaira, $feePercentage);
            $totalDebit = bcadd($grossNaira, $feeAmount, 4);

            // Validate minimum NGN
            $minNgn = (string) config('trading.minimum_amounts.trade_ngn');
            if (bccomp($grossNaira, $minNgn, 4) < 0) {
                throw new MinimumAmountException(
                    "Minimum trade amount is NGN {$minNgn}. Your trade value is NGN {$grossNaira}."
                );
            }

            // Validate balance
            if (bccomp($wallet->balance, $totalDebit, 4) < 0) {
                throw new InsufficientBalanceException(
                    "Insufficient Naira balance. Required: NGN {$totalDebit}, Available: NGN {$wallet->balance}"
                );
            }

            // Execute: Debit Naira
            $nairaTransaction = $this->walletService->debit(
                $wallet,
                (float) $totalDebit,
                TransactionType::TRADE_DEBIT,
                "Buy {$amount} {$crypto->value} at NGN {$rate->ngnPrice}",
            );

            // Execute: Credit Crypto
            $cryptoTransaction = $this->cryptoWalletService->credit(
                $cryptoWallet,
                (float) $amount,
                CryptoTransactionType::TRADE_CREDIT,
                "Bought {$amount} {$crypto->value}",
            );

            // Create Trade record
            $trade = Trade::create([
                'user_id'               => $user->id,
                'reference'             => 'TRD-' . Str::uuid(),
                'type'                  => TradeType::BUY->value,
                'crypto_currency'       => $crypto->value,
                'crypto_amount'         => $amount,
                'rate'                  => $rate->ngnPrice,
                'naira_amount'          => $grossNaira,
                'fee_percentage'        => $feePercentage,
                'fee_amount'            => $feeAmount,
                'net_amount'            => $totalDebit,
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
                'description' => "Fee from BUY {$amount} {$crypto->value}",
                'reference'   => 'FEE-' . Str::uuid(),
            ]);

            return $trade;
        });
    }

    public function executeSell(User $user, CryptoCurrency $crypto, string $amount): Trade
    {
        $this->validateMinimumCryptoAmount($crypto, $amount);

        $rate = $this->rateService->getRateFor($crypto);

        return DB::transaction(function () use ($user, $crypto, $amount, $rate) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            $cryptoWallet = CryptoWallet::where('user_id', $user->id)
                ->where('crypto_currency', $crypto->value)
                ->lockForUpdate()
                ->first();

            // Calculate amounts
            $grossNaira = bcmul($amount, $rate->ngnPrice, 4);
            $feePercentage = $this->feeService->getSellFeePercentage();
            $feeAmount = $this->feeService->calculateFee($grossNaira, $feePercentage);
            $netCredit = bcsub($grossNaira, $feeAmount, 4);

            // Validate minimum NGN
            $minNgn = (string) config('trading.minimum_amounts.trade_ngn');
            if (bccomp($grossNaira, $minNgn, 4) < 0) {
                throw new MinimumAmountException(
                    "Minimum trade amount is NGN {$minNgn}. Your trade value is NGN {$grossNaira}."
                );
            }

            // Validate crypto balance
            if (bccomp($cryptoWallet->balance, $amount, 8) < 0) {
                throw new InsufficientBalanceException(
                    "Insufficient {$crypto->value} balance. Required: {$amount}, Available: {$cryptoWallet->balance}"
                );
            }

            // Execute: Debit Crypto
            $cryptoTransaction = $this->cryptoWalletService->debit(
                $cryptoWallet,
                (float) $amount,
                CryptoTransactionType::TRADE_DEBIT,
                "Sold {$amount} {$crypto->value}",
            );

            // Execute: Credit Naira
            $nairaTransaction = $this->walletService->credit(
                $wallet,
                (float) $netCredit,
                TransactionType::TRADE_CREDIT,
                "Sell {$amount} {$crypto->value} at NGN {$rate->ngnPrice}",
            );

            // Create Trade record
            $trade = Trade::create([
                'user_id'               => $user->id,
                'reference'             => 'TRD-' . Str::uuid(),
                'type'                  => TradeType::SELL->value,
                'crypto_currency'       => $crypto->value,
                'crypto_amount'         => $amount,
                'rate'                  => $rate->ngnPrice,
                'naira_amount'          => $grossNaira,
                'fee_percentage'        => $feePercentage,
                'fee_amount'            => $feeAmount,
                'net_amount'            => $netCredit,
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
                'description' => "Fee from SELL {$amount} {$crypto->value}",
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
                "Minimum {$crypto->value} trade amount is {$minimum}. You provided {$amount}."
            );
        }
    }
}
