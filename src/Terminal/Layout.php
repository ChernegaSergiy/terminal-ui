<?php

declare(strict_types=1);

namespace ChernegaSergiy\TerminalUi\Terminal;

/**
 * Small helpers for aligning text in a fixed-width terminal layout.
 *
 * All widths are measured in terminal cells (mb_strwidth), so wide characters
 * count as two cells. Helpers take the plain text: ANSI styling is applied by
 * the caller and must not be counted towards the width.
 */
final class Layout
{
    public const HORIZONTAL_RULE = '─';

    /**
     * Returns $count spaces, or an empty string when $count is not positive.
     */
    public static function spaces(int $count) : string
    {
        return str_repeat(' ', max(0, $count));
    }

    /**
     * Returns the spaces that fill $plain up to $width cells.
     *
     * The text itself is not returned, so the caller can style it first:
     * Ansi::style(Ansi::BOLD_YELLOW, $text) . Layout::padding($text, $width).
     */
    public static function padding(string $plain, int $width) : string
    {
        return self::spaces($width - mb_strwidth($plain));
    }

    /**
     * Builds a horizontal border line: two corners around $width cells of rules.
     *
     * A non-empty $label is centred in the rule (cut to fit) and styled with
     * $labelCodes, which is how a box shows that content continues beyond its edge.
     */
    public static function rule(string $leftCorner, string $rightCorner, int $width, string $label = '', string $labelCodes = '') : string
    {
        if ('' === $label) {
            return $leftCorner . str_repeat(self::HORIZONTAL_RULE, max(0, $width)) . $rightCorner;
        }

        $label = mb_strimwidth($label, 0, max(0, $width));
        $remaining = max(0, $width - mb_strwidth($label));
        $left = intdiv($remaining, 2);
        $right = $remaining - $left;
        $styled = '' === $labelCodes ? $label : Ansi::style($labelCodes, $label);

        return $leftCorner
            . str_repeat(self::HORIZONTAL_RULE, $left)
            . $styled
            . str_repeat(self::HORIZONTAL_RULE, $right)
            . $rightCorner;
    }
}
