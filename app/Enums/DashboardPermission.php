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
    case ViewPlots = 'plots.view';
    case ManagePlots = 'plots.manage';
    case ManageRegions = 'regions.manage';
    case ViewCompanies = 'companies.view';
    case ManageCompanies = 'companies.manage';
    case ManageEmployees = 'companies.employees';
    case ManageProducts = 'companies.products';
    case ManageCompanyTypes = 'companies.types';
    case ReviewApplications = 'companies.applications';
    case MessageCompanies = 'companies.messages';
    case ViewAccounts = 'accounts.view';
    case OpenAccounts = 'accounts.open';
    case CorrectAccounts = 'accounts.correct';
    case ManagePinConsoles = 'pin_consoles.manage';
    case ManageItems = 'items.manage';
    case ManageProgression = 'progression.manage';
    case ManageLists = 'lists.manage';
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
            self::ViewPlots => 'View plots',
            self::ManagePlots => 'Manage plots',
            self::ManageRegions => 'Manage cities and regions',
            self::ViewCompanies => 'View companies',
            self::ManageCompanies => 'Register and close companies, and change their owner, type and country',
            self::ManageEmployees => 'Change the employees of companies',
            self::ManageProducts => 'Choose the products of companies and manage item groups',
            self::ManageCompanyTypes => 'Manage the types of companies',
            self::ReviewApplications => 'Approve and reject applications for a company',
            self::MessageCompanies => 'Send messages to companies',
            self::ViewAccounts => 'View bank accounts',
            self::OpenAccounts => 'Open bank accounts',
            self::CorrectAccounts => 'Correct balances',
            self::ManagePinConsoles => 'Turn PIN consoles on and off',
            self::ManageItems => 'Manage items and their categories',
            self::ManageProgression => 'Manage mines, ores, sell prices and the progression of players',
            self::ManageLists => 'Manage chat colors and countries',
            self::ViewLogs => 'View logs',
        };
    }

    /** Returns the text for a permission in the language of the user, or its name when the Dashboard does not know it. */
    public static function label(string $permission): string
    {
        $key = "dashboard.permissions.{$permission}";

        return trans()->has($key) ? __($key) : $permission;
    }
}
