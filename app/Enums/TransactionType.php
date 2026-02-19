<?php

namespace App\Enums;

enum TransactionType: string
{
    case DEPOSIT      = 'deposit';
    case WITHDRAWAL   = 'withdrawal';
    case TRADE_DEBIT  = 'trade_debit';
    case TRADE_CREDIT = 'trade_credit';
    case FEE_DEBIT    = 'fee_debit';
}
