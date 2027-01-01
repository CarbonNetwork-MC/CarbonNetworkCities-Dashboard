<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Enums\AuditSource;
use App\Models\AuditLog;
use App\Models\ChatColor;
use App\Models\City;
use App\Models\Company;
use App\Models\CompanyApplication;
use App\Models\CompanyBankAccount;
use App\Models\CompanyProduct;
use App\Models\CompanyType;
use App\Models\Country;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemGroup;
use App\Models\PersonalBankAccount;
use App\Models\PinConsole;
use App\Models\Player;
use App\Models\Plot;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

/** Records changes of users, roles, players, lists, cities, regions, plots, bank accounts, PIN consoles, companies, their types and applications, products, items, categories and item groups. The email address of a user is never recorded. */
class StaffAudit
{
    /**
     * @param  User|null  $actor  null for the console
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        ?User $actor,
        AuditAction $action,
        User|Role|Player|ChatColor|Country|City|Region|Plot|PersonalBankAccount|CompanyBankAccount|PinConsole|Company|CompanyProduct|CompanyType|CompanyApplication|Item|ItemCategory|ItemGroup $subject,
        ?array $before = null,
        ?array $after = null,
        ?string $playerUuid = null,
    ): void {
        AuditLog::query()->create([
            'source' => AuditSource::Dashboard,
            'actor_user_uuid' => $actor?->uuid,
            'action' => $action->value,
            'subject_type' => Str::before($action->value, '.'),
            'subject' => Str::limit(match (true) {
                $subject instanceof Player => $subject->username,
                $subject instanceof Plot => $subject->code,
                $subject instanceof PersonalBankAccount => "#{$subject->id} {$subject->player->username}",
                $subject instanceof CompanyBankAccount => "#{$subject->id} {$subject->company->name}",
                $subject instanceof PinConsole => "{$subject->world} {$subject->x} {$subject->y} {$subject->z}",
                $subject instanceof CompanyProduct => "{$subject->company->name}: {$subject->item->plainName()}",
                $subject instanceof CompanyType => $subject->code,
                $subject instanceof Item => $subject->internal_id,
                $subject instanceof ItemCategory => $subject->display_name,
                default => $subject->name,
            }, 180),
            'player_uuid' => $playerUuid,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
