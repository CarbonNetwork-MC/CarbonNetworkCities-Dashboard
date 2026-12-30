<?php

namespace App\Enums;

/** What the Dashboard records in the audit log. Cities uses the same keys, so they must not change. */
enum AuditAction: string
{
    case GrantAdded = 'grant.added';
    case GrantRemoved = 'grant.removed';
    case UserResetLinkSent = 'user.reset_link_sent';
    case UserUnlinked = 'user.unlinked';
    case UserDeleted = 'user.deleted';
    case UserRoleAdded = 'user.role_added';
    case UserRoleRemoved = 'user.role_removed';
    case UserPermissionRemoved = 'user.permission_removed';
    case RoleCreated = 'role.created';
    case RoleChanged = 'role.changed';
    case RoleDeleted = 'role.deleted';
}
