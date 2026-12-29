<?php

namespace App\Enums;

/** The owner has no role, because the owner is not an employee. */
enum CompanyRole: string
{
    case Employee = 'employee';
    case Manager = 'manager';
}
