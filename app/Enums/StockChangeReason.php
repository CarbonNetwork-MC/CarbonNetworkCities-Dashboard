<?php

namespace App\Enums;

enum StockChangeReason: string
{
    case Added = 'added';
    case Removed = 'removed';
    case Sale = 'sale';
    case SaleCancelled = 'sale_cancelled';
}
