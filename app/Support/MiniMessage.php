<?php

namespace App\Support;

/**
 * Reads the colors in names and lore of items. Only colors and simple styles are allowed. Cities can show more, but the
 * Dashboard could not show those the same way.
 */
class MiniMessage
{
    private const COLORS = [
        'black' => '#000000', 'dark_blue' => '#0000aa', 'dark_green' => '#00aa00', 'dark_aqua' => '#00aaaa',
        'dark_red' => '#aa0000', 'dark_purple' => '#aa00aa', 'gold' => '#ffaa00', 'gray' => '#aaaaaa',
        'grey' => '#aaaaaa', 'dark_gray' => '#555555', 'dark_grey' => '#555555', 'blue' => '#5555ff',
        'green' => '#55ff55', 'aqua' => '#55ffff', 'red' => '#ff5555', 'light_purple' => '#ff55ff',
        'yellow' => '#ffff55', 'white' => '#ffffff',
    ];

    private const STYLES = [
        'bold' => 'font-weight: 700', 'b' => 'font-weight: 700',
        'italic' => 'font-style: italic', 'i' => 'font-style: italic', 'em' => 'font-style: italic',
        'underlined' => 'text-decoration-line: underline', 'u' => 'text-decoration-line: underline',
        'strikethrough' => 'text-decoration-line: line-through', 'st' => 'text-decoration-line: line-through',
    ];

    public static function isValid(string $text): bool
    {
        return self::parse($text) !== null;
    }

    /**
     * Splits the text into parts with their CSS.
     *
     * @return list<array{text: string, style: string}>|null null when a tag is unknown or not written correctly
     */
    public static function parse(string $text): ?array
    {
        // Cities refuses § in a text, and a backslash changes how the next tag is read.
        if (preg_match('/[§\\\\\p{Cc}]/u', $text) !== 0) {
            return null;
        }

        $parts = [];
        $open = [];
        foreach (preg_split('/(<[^<>]*>)/', $text, flags: PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
            if (! str_starts_with($piece, '<') || ! str_ends_with($piece, '>')) {
                if (str_contains($piece, '<')) {
                    return null;
                }
                $parts[] = ['text' => $piece, 'style' => implode('; ', $open)];

                continue;
            }

            $tag = mb_strtolower(trim($piece, '<>'));
            if ($tag === 'reset') {
                $open = [];
            } elseif (str_starts_with($tag, '/')) {
                // A closing tag also closes everything that was opened after it.
                $position = array_search(substr($tag, 1), array_keys($open), true);
                if ($position === false) {
                    return null;
                }
                $open = array_slice($open, 0, $position, true);
            } else {
                $style = self::style($tag);
                if ($style === null) {
                    return null;
                }
                unset($open[$tag]);
                $open[$tag] = $style;
            }
        }

        return $parts;
    }

    private static function style(string $tag): ?string
    {
        $color = self::COLORS[$tag] ?? (preg_match('/^#[0-9a-f]{6}$/D', $tag) === 1 ? $tag : null);

        return $color === null ? self::STYLES[$tag] ?? null : "color: {$color}";
    }
}
