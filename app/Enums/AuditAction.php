<?php

namespace App\Enums;

/** What the Dashboard records in the audit log. Cities uses the same keys, so they must not change. */
enum AuditAction: string
{
    case GrantAdded = 'grant.added';
    case GrantRemoved = 'grant.removed';
    case PlayerLanguageSet = 'player.language_set';
    case PlayerCountrySet = 'player.country_set';
    case PlayerPrefixAdded = 'player.prefix_added';
    case PlayerPrefixRemoved = 'player.prefix_removed';
    case PlayerColorAdded = 'player.color_added';
    case PlayerColorRemoved = 'player.color_removed';
    case ChatColorAdded = 'chat_color.added';
    case ChatColorChanged = 'chat_color.changed';
    case ChatColorRemoved = 'chat_color.removed';
    case CountryAdded = 'country.added';
    case CountryChanged = 'country.changed';
    case CountryRemoved = 'country.removed';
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
