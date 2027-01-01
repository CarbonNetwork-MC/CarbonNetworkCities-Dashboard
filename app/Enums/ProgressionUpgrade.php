<?php

namespace App\Enums;

/** The values and requirements must match the ProgressionUpgrade enum of the Cities plugin. */
enum ProgressionUpgrade: string
{
    case QuickHands = 'quick_hands';
    case Apprentice = 'apprentice';
    case DoubleDrop = 'double_drop';
    case Prospector = 'prospector';
    case GemFinder = 'gem_finder';
    case RichVein = 'rich_vein';

    /** The rank of the required upgrade that a player needs first. */
    public const int REQUIRED_RANK = 2;

    public function label(): string
    {
        return __("dashboard.progression.upgrades.{$this->value}.name");
    }

    public function profession(): Profession
    {
        return Profession::Mining;
    }

    public function requirement(): ?self
    {
        return match ($this) {
            self::Prospector => self::QuickHands,
            self::GemFinder => self::Prospector,
            self::RichVein => self::DoubleDrop,
            default => null,
        };
    }
}
