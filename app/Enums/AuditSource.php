<?php

namespace App\Enums;

enum AuditSource: string
{
    case Game = 'game';
    case Dashboard = 'dashboard';
}
