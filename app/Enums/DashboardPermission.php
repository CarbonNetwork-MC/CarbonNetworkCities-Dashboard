<?php

namespace App\Enums;

/** Every permission the Dashboard checks. RolesAndPermissionsSeeder writes them to the database. */
enum DashboardPermission: string
{
    case ViewUsers = 'users.view';
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case ViewPlayers = 'players.view';
    case ManagePlayers = 'players.manage';
    case ViewGrants = 'grants.view';
    case ManageGrants = 'grants.manage';
    case ViewLogs = 'logs.view';

    public function displayName(): string
    {
        return match ($this) {
            self::ViewUsers => 'View users',
            self::ManageUsers => 'Manage users',
            self::ManageRoles => 'Manage roles',
            self::ViewPlayers => 'View players',
            self::ManagePlayers => 'Manage players',
            self::ViewGrants => 'View grants',
            self::ManageGrants => 'Add and remove grants',
            self::ViewLogs => 'View logs',
        };
    }
}
