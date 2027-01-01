<?php

namespace App\Support;

use App\Enums\DashboardPermission;
use App\Models\User;

/** The pages for staff. A new page only needs a row here and a route with the same permission. */
class AdminMenu
{
    /**
     * Returns the groups with pages that the user may open, in the order of the menu. A group with one page is shown as
     * just that page.
     *
     * @return list<array{icon: string, label: string, active: bool, pages: non-empty-list<array{route: string, active: string, icon: string, label: string}>}>
     */
    public static function for(User $user): array
    {
        $groups = [
            ['shield', 'dashboard.admin_groups.access', [
                ['admin.users.index', 'admin.users.*', 'users', 'dashboard.users.title', DashboardPermission::ViewUsers],
                ['admin.roles.index', 'admin.roles.*', 'shield', 'dashboard.roles.title', DashboardPermission::ManageRoles],
            ]],
            ['user', 'dashboard.admin_groups.players', [
                ['admin.players.index', 'admin.players.*', 'user', 'dashboard.players.title', DashboardPermission::ViewPlayers],
                ['admin.grants', 'admin.grants', 'gift', 'dashboard.grants.title', DashboardPermission::ViewGrants],
            ]],
            ['map', 'dashboard.admin_groups.world', [
                ['admin.cities.index', 'admin.cities.*', 'building', 'dashboard.world.cities.title', DashboardPermission::ManageRegions],
                ['admin.regions.index', 'admin.regions.*', 'map', 'dashboard.world.regions.title', DashboardPermission::ManageRegions],
                ['admin.plots.index', 'admin.plots.*', 'pin', 'dashboard.world.plots.title', DashboardPermission::ViewPlots],
            ]],
            ['bank', 'dashboard.admin_groups.economy', [
                ['admin.companies.index', 'admin.companies.*', 'briefcase', 'dashboard.companies.title', DashboardPermission::ViewCompanies],
                ['admin.applications.index', 'admin.applications.*', 'document', 'dashboard.applications.title', DashboardPermission::ReviewApplications],
                ['admin.types.index', 'admin.types.*', 'swatch', 'dashboard.types.title', DashboardPermission::ManageCompanyTypes],
                ['admin.groups.index', 'admin.groups.*', 'list', 'dashboard.shop.groups', DashboardPermission::ManageProducts],
                ['admin.accounts.index', 'admin.accounts.*', 'bank', 'dashboard.accounts.title', DashboardPermission::ViewAccounts],
                ['admin.consoles', 'admin.consoles', 'card', 'dashboard.bank.consoles.title', DashboardPermission::ManagePinConsoles],
            ]],
            ['chart', 'dashboard.progression.title', [
                ['admin.mines.index', 'admin.mines.*', 'pin', 'dashboard.progression.mines.title', DashboardPermission::ManageProgression],
                ['admin.ores', 'admin.ores', 'list', 'dashboard.progression.ores.title', DashboardPermission::ManageProgression],
                ['admin.prices', 'admin.prices', 'cash', 'dashboard.progression.prices.title', DashboardPermission::ManageProgression],
                ['admin.progression', 'admin.progression', 'cog', 'dashboard.progression.rules.title', DashboardPermission::ManageProgression],
            ]],
            ['box', 'dashboard.admin_groups.items', [
                ['admin.items.index', 'admin.items.*', 'box', 'dashboard.items.title', DashboardPermission::ManageItems],
                ['admin.categories.index', 'admin.categories.*', 'list', 'dashboard.items.categories.title', DashboardPermission::ManageItems],
            ]],
            ['list', 'dashboard.admin_groups.lists', [
                ['admin.colors.index', 'admin.colors.*', 'swatch', 'dashboard.lists.colors.title', DashboardPermission::ManageLists],
                ['admin.countries.index', 'admin.countries.*', 'flag', 'dashboard.lists.countries.title', DashboardPermission::ManageLists],
                ['admin.languages', 'admin.languages', 'language', 'dashboard.lists.languages.title', DashboardPermission::ManageLists],
            ]],
            ['document', 'dashboard.logs.title', [
                ['admin.logs', 'admin.logs', 'document', 'dashboard.logs.title', DashboardPermission::ViewLogs],
            ]],
        ];
        $allowed = [];
        foreach ($groups as [$groupIcon, $groupLabel, $rows]) {
            $pages = [];
            foreach ($rows as [$route, $active, $icon, $label, $permission]) {
                if ($user->can($permission->value)) {
                    $pages[] = ['route' => $route, 'active' => $active, 'icon' => $icon, 'label' => __($label)];
                }
            }
            if ($pages !== []) {
                $allowed[] = [
                    'icon' => $groupIcon,
                    'label' => __($groupLabel),
                    'active' => request()->routeIs(array_column($pages, 'active')),
                    'pages' => $pages,
                ];
            }
        }

        return $allowed;
    }
}
