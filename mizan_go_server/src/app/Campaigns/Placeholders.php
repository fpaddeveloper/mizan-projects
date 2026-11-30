<?php

namespace App\Campaigns;

/**
 * Names in curly braces in a page's text, like {aset}, that the admin gives a
 * value in the campaign form. Names are letters, digits and underscores and
 * ignore case. The text keeps the names; the app gets the values.
 */
class Placeholders
{
    public const PATTERN = '/\{([A-Za-z0-9_]{1,40})\}/';

    /** Distinct names in $text, lowercase, in order of first use. */
    public static function names(?string $text): array
    {
        preg_match_all(self::PATTERN, (string) $text, $m);

        return array_values(array_unique(array_map('strtolower', $m[1])));
    }

    /** Puts each value in place of its {name}, escaped as text. Names without a value stay as written. */
    public static function fill(?string $html, ?array $values): string
    {
        $values = array_change_key_case($values ?? [], CASE_LOWER);

        return preg_replace_callback(
            self::PATTERN,
            fn ($m) => array_key_exists($k = strtolower($m[1]), $values)
                ? htmlspecialchars((string) $values[$k], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                : $m[0],
            (string) $html,
        );
    }
}
