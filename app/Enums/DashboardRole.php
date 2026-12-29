<?php

namespace App\Enums;

enum DashboardRole: string
{
    /** Passes every permission check. */
    case Superadmin = 'Superadmin';
}
