<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    /** The player paid and the company exists. */
    case Registered = 'registered';

    /**
     * A player has at most one application with one of these.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Approved];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
