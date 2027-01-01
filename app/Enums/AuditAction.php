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
    case CityCreated = 'city.created';
    case CityChanged = 'city.changed';
    case CityDeleted = 'city.deleted';
    case RegionChanged = 'region.changed';
    case RegionDeleted = 'region.deleted';
    case PlotChanged = 'plot.changed';
    case PlotDeleted = 'plot.deleted';
    case PlotOwnerSet = 'plot.owner_set';
    case PlotOwnerRemoved = 'plot.owner_removed';
    case PlotMemberAdded = 'plot.member_added';
    case PlotMemberRemoved = 'plot.member_removed';
    case BankAccountOpened = 'bank_account.opened';
    case BankAccountCorrected = 'bank_account.corrected';
    case PinConsoleTurnedOn = 'pin_console.turned_on';
    case PinConsoleTurnedOff = 'pin_console.turned_off';
    case CompanyProductAdded = 'company_product.added';
    case CompanyProductChanged = 'company_product.changed';
    case CompanyProductRemoved = 'company_product.removed';
    case CompanyTypeSet = 'company.type_set';
    case CompanyMessageSent = 'company.message_sent';
    case CompanyTypeCreated = 'company_type.created';
    case CompanyTypeChanged = 'company_type.changed';
    case CompanyApplicationApproved = 'company_application.approved';
    case CompanyApplicationRejected = 'company_application.rejected';
    case ItemCreated = 'item.created';
    case ItemChanged = 'item.changed';
    case ItemTurnedOn = 'item.turned_on';
    case ItemTurnedOff = 'item.turned_off';
    case ItemCategoryCreated = 'item_category.created';
    case ItemCategoryChanged = 'item_category.changed';
    case ItemCategoryDeleted = 'item_category.deleted';
    case ItemGroupCreated = 'item_group.created';
    case ItemGroupChanged = 'item_group.changed';
    case ItemGroupDeleted = 'item_group.deleted';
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
