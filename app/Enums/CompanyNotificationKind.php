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

    /** The order of this company is on its way to a wholesaler in its own country. */
    case OrderShipped = 'order_shipped';

    /** An order of another company arrives at this wholesaler. */
    case OrderExpected = 'order_expected';

    /** Someone is bringing the order to the plot of this company. */
    case OrderDriving = 'order_driving';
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
