<?php

namespace App\Enums;

/** What the Dashboard records in the audit log. Cities uses the same keys, so they must not change. */
enum AuditAction: string
{
    case GrantAdded = 'grant.added';
    case GrantRemoved = 'grant.removed';
}
