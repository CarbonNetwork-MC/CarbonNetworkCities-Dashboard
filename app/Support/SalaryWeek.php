<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** The weeks of salaries, from Monday to Sunday in Dutch time. A week is stored as its Monday, such as `2026-12-28`. */
class SalaryWeek
{
    public static function current(): string
    {
        return CarbonImmutable::now('Europe/Amsterdam')->startOfWeek(CarbonInterface::MONDAY)->toDateString();
    }

    public static function isOver(string $week): bool
    {
        return $week < self::current();
    }

    public static function label(string $week): string
    {
        $monday = CarbonImmutable::parse($week);

        return __('dashboard.salary.week_label', [
            'from' => $monday->format('d-m-Y'), 'to' => $monday->addDays(6)->format('d-m-Y'),
        ]);
    }
}
