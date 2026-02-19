<?php

namespace App\Enums;

enum TradeStatus: string
{
    case COMPLETED = 'completed';
    case FAILED    = 'failed';
}
