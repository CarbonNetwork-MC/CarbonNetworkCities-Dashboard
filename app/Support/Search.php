<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class Search
{
    /**
     * Finds text anywhere in the column. SQLite and MariaDB do not share a default escape character, and a player name
     * often has an underscore.
     *
     * @param  Builder<*>  $query
     * @param  'username'|'past_username'|'name'|'display_name'|'code'|'coc_number'|'email'  $column
     */
    public static function contains(Builder $query, string $column, string $text): void
    {
        $query->whereRaw(
            "{$column} LIKE ? ESCAPE '!'",
            ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%'],
        );
    }
}
