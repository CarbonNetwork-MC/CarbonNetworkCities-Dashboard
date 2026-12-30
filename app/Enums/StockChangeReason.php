<?php

namespace App\Enums;

enum StockChangeReason: string
{
    case Added = 'added';
    case Removed = 'removed';
    case Sale = 'sale';
    case SaleCancelled = 'sale_cancelled';

    /** Another company ordered it here. */
    case Order = 'order';
    case OrderCancelled = 'order_cancelled';

    /** This company collected it from a wholesaler. */
    case OrderDelivered = 'order_delivered';
}
