<?php

namespace App\Dashboard;

/**
 * Looker Studio embed URL with filters in the `params` parameter:
 * `<embedUrl>?params=encodeURIComponent({"df25": encodeURIComponent("include␀0␀IN␀AREA 1")})` where ␀ = U+E000.
 * Same output as LookerUrl.kt / looker.ts in mizan-server.
 */
final class LookerUrl
{
    private const SEP = "\u{E000}";

    /** IN filter ("is one of"): include / 0 / IN / value / value / ... */
    public static function filterValue(string ...$values): string
    {
        return implode(self::SEP, ['include', '0', 'IN', ...$values]);
    }

    /**
     * Each value as written plus its UPPER, lower and Title Case forms, so an IN filter matches the report's data
     * whatever letter case it uses ("KCU Jakarta MMS" also matches "KCU JAKARTA MMS"). Order kept, no duplicates.
     */
    public static function caseVariants(string ...$values): array
    {
        $out = [];
        foreach ($values as $value) {
            $value = trim($value);
            foreach ([$value, mb_strtoupper($value), mb_strtolower($value), mb_convert_case($value, MB_CASE_TITLE)] as $variant) {
                $out[$variant] = true;
            }
        }

        return array_keys($out);
    }

    /** @param  array<string, string>  $filters  parameter id (e.g. df25) => filterValue(). No filters = embedUrl as is. */
    public static function build(string $embedUrl, array $filters): string
    {
        if ($filters === []) {
            return $embedUrl;
        }

        // Parameter ids are letters/digits/_ (validated) and values are already encoded, so they are safe as raw JSON
        $pairs = [];
        foreach ($filters as $id => $raw) {
            $pairs[] = '"'.$id.'":"'.self::encodeUriComponent($raw).'"';
        }
        $json = '{'.implode(',', $pairs).'}';
        $separator = str_contains($embedUrl, '?') ? '&' : '?';

        return $embedUrl.$separator.'params='.self::encodeUriComponent($json);
    }

    /** Same as JavaScript encodeURIComponent (rawurlencode also encodes !*'()). */
    public static function encodeUriComponent(string $text): string
    {
        return strtr(rawurlencode($text), ['%21' => '!', '%2A' => '*', '%27' => "'", '%28' => '(', '%29' => ')']);
    }

    /** One value per line -> list (trimmed, no empty lines or duplicates, order kept). */
    public static function splitItems(?string $text): array
    {
        $items = array_map('trim', preg_split('/\R/u', (string) $text));

        return array_values(array_unique(array_filter($items, fn ($v) => $v !== '')));
    }
}
