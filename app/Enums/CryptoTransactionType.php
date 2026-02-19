<?php

namespace App\Enums;

enum CryptoTransactionType: string
{
    case TRADE_CREDIT = 'trade_credit';
    case TRADE_DEBIT  = 'trade_debit';
}
