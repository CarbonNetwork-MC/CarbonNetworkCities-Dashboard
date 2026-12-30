<?php

namespace App\Actions\Lists;

use App\Enums\AuditAction;
use App\Models\ChatColor;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveChatColor
{
    /** `/modify addcolor` uses this word for every color. */
    private const RESERVED_NAME = 'all';

    public function __construct(private readonly ChangeLists $changeLists) {}

    /**
     * Creates a chat color, or changes one. The name of a standard color stays, because the config of Cities uses it.
     *
     * @param  int|null  $colorId  null for a new color
     * @param  string  $hex  `#rrggbb`
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the name is in use
     */
    public function handle(User $actor, ?int $colorId, string $name, string $hex, bool $bold): bool
    {
        return $this->changeLists->handle(function () use ($actor, $colorId, $name, $hex, $bold): ?ChatColor {
            // Locks the whole list, so two new colors cannot get the same name.
            $colors = ChatColor::query()->lockForUpdate()->get();
            $color = $colorId === null ? new ChatColor : $colors->findOrFail($colorId);
            $name = $color->isStandard() ? $color->name : self::key($name);
            if ($name === self::RESERVED_NAME || $colors->where('id', '!==', $color->id)->contains('name', $name)) {
                throw ValidationException::withMessages(['name' => __('dashboard.lists.name_taken')]);
            }

            $before = $color->exists ? $color->auditValues() : null;
            $hex = Str::upper($hex);
            // The standard colors use the names of Minecraft, such as <dark_blue>, until they look different.
            if ($hex !== Str::upper((string) $color->hex) || $bold !== $color->is_bold) {
                $color->fill([
                    'hex' => $hex,
                    'is_bold' => $bold,
                    'open_tag' => "<{$hex}>".($bold ? '<bold>' : ''),
                    'close_tag' => ($bold ? '</bold>' : '')."</{$hex}>",
                ]);
            }
            $color->name = $name;
            if (! $color->isDirty()) {
                return null;
            }

            $color->save();
            $after = $color->auditValues();
            StaffAudit::record(
                $actor, $before === null ? AuditAction::ChatColorAdded : AuditAction::ChatColorChanged, $color,
                before: $before === null ? null : array_diff_assoc($before, $after),
                after: $before === null ? $after : array_diff_assoc($after, $before),
            );

            return $color;
        });
    }

    /** Returns the name as Cities uses it in commands, such as `ocean_blue`. */
    private static function key(string $name): string
    {
        return Str::lower((string) preg_replace('/[\s_]+/', '_', trim($name)));
    }
}
