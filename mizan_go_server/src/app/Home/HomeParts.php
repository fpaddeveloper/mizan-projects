<?php

namespace App\Home;

use App\Models\User;

/**
 * How someone arranged their Home below the greeting: every part in their order and the ones they hid. A part
 * also shows only when there is something in it for them (the app checks that), and a part added later goes in
 * at its place in the default order, shown.
 */
final class HomeParts
{
    /** In the default order */
    public const PARTS = ['prayer', 'campaigns', 'maintenance', 'race', 'help', 'dashboards'];

    /** @return array{order: list<string>, hidden: list<string>} */
    public static function of(User $user): array
    {
        return self::normalize(is_array($user->home_parts) ? $user->home_parts : []);
    }

    public static function save(User $user, array $order, array $hidden): void
    {
        $user->update(['home_parts' => self::normalize(['order' => $order, 'hidden' => $hidden])]);
    }

    /** @return array{order: list<string>, hidden: list<string>} */
    public static function normalize(array $saved): array
    {
        $order = array_values(array_unique(array_intersect(self::strings($saved['order'] ?? []), self::PARTS)));
        foreach (self::PARTS as $i => $part) {
            if (! in_array($part, $order, true)) {
                // Right after the part before it in the default order
                $after = array_search(self::PARTS[$i - 1] ?? null, $order, true);
                array_splice($order, $after === false ? 0 : $after + 1, 0, $part);
            }
        }

        return [
            'order' => $order,
            'hidden' => array_values(array_intersect($order, self::strings($saved['hidden'] ?? []))),
        ];
    }

    /** @return list<string> */
    private static function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }
}
