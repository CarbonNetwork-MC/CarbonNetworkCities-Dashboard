<?php

namespace App\Enums;

enum CompanyNotificationKind: string
{
    case StockLow = 'stock_low';
    case StockCritical = 'stock_critical';
    case StockEmpty = 'stock_empty';
    case Message = 'message';
    case OrderPlaced = 'order_placed';
    case OrderReady = 'order_ready';
    case OrderDelivered = 'order_delivered';
    case OrderCancelled = 'order_cancelled';

    /** How serious a stock notification is. Others return zero. */
    public function severity(): int
    {
        return match ($this) {
            self::StockLow => 1,
            self::StockCritical => 2,
            self::StockEmpty => 3,
            default => 0,
        };
    }
}
