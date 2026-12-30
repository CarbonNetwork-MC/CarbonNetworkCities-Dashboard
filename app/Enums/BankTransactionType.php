<?php

namespace App\Enums;

enum BankTransactionType: string
{
    case OpeningBalance = 'opening_balance';
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Payment = 'payment';
    case PaymentReceived = 'payment_received';
    case Refund = 'refund';

    /**
     * The types that take money from the account. AtmHistoryMenu in Cities has the same list.
     *
     * @return list<self>
     */
    public static function outgoing(): array
    {
        return [self::Withdrawal, self::TransferOut, self::Payment];
    }

    public function isOutgoing(): bool
    {
        return in_array($this, self::outgoing(), true);
    }
}
