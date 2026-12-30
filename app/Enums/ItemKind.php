<?php

namespace App\Enums;

/** What an item is in Cities. It follows from `items.data` and never changes, because items of players keep it. */
enum ItemKind: string
{
    case Regular = 'regular';
    case Food = 'food';
    case Tool = 'tool';
    case Card = 'card';
    case Cash = 'cash';

    /**
     * Cards and cash need code in Cities, so staff cannot make new ones.
     *
     * @return list<self>
     */
    public static function creatable(): array
    {
        return [self::Regular, self::Food, self::Tool];
    }

    public function isPlaceable(): bool
    {
        return $this === self::Regular || $this === self::Tool;
    }

    /** Cities writes the lines below the name of a card itself. */
    public function hasLore(): bool
    {
        return $this !== self::Card;
    }
}
