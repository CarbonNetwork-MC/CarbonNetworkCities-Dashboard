<?php

namespace App\Support;

use App\Enums\DashboardPermission;
use App\Models\User;

/** The pages for staff. A new page only needs a row here and a route with the same permission. */
class AdminMenu
{
    /**
     * Returns the pages that the user may open, in the order of the menu.
     *
     * @return list<array{route: string, icon: string, label: string}>
     */
    public static function for(User $user): array
    {
        $pages = [
            ['admin.grants', 'gift', 'dashboard.grants.title', DashboardPermission::ViewGrants],
            ['admin.logs', 'document', 'dashboard.logs.title', DashboardPermission::ViewLogs],
        ];
        $allowed = [];
        foreach ($pages as [$route, $icon, $label, $permission]) {
            if ($user->can($permission->value)) {
                $allowed[] = ['route' => $route, 'icon' => $icon, 'label' => __($label)];
            }
        }

        return $allowed;
    }
}
