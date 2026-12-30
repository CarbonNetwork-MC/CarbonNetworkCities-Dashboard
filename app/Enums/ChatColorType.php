<?php

namespace App\Enums;

/** Where a chat color is used. The database also has `name`, but Cities does not use it yet. */
enum ChatColorType: string
{
    case Chat = 'chat';
    case Prefix = 'prefix';
    case Level = 'level';
}
