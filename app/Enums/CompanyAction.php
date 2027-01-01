<?php

namespace App\Enums;

enum CompanyAction: string
{
    case Registered = 'registered';
    case OwnerChanged = 'owner_changed';
    case Hired = 'hired';
    case Fired = 'fired';
    case RoleChanged = 'role_changed';
    case Closed = 'closed';
    case CardIssued = 'card_issued';
    case HoldingJoined = 'holding_joined';
    case HoldingLeft = 'holding_left';
}
