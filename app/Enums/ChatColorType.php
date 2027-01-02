<?php

namespace App\Enums;

/**
 * Where players can have a chat color. The database also has `level` and `name`, but the color of the level follows from
 * the Cities level and Cities does not use colors for names yet.
 */
enum ChatColorType: string
{
    case Chat = 'chat';
    case Prefix = 'prefix';
}
