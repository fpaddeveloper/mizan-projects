<?php

namespace App\Employees;

/** How two ways of writing a person's or an office's name are compared. */
final class Names
{
    /** "  sari  dewi " and "Sari Dewi" give the same key. */
    public static function person(?string $name): string
    {
        $name = mb_strtoupper(trim((string) $name));
        $name = preg_replace('/[^\p{L}\p{N} ]+/u', ' ', $name);

        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /** NIPs are kept without dots or spaces: "22.0072.1.79" is "220072179". Null when empty. */
    public static function nip(?string $nip): ?string
    {
        $nip = mb_strtoupper(preg_replace('/[.\s]+/u', '', (string) $nip));

        return $nip === '' ? null : $nip;
    }

    /**
     * Office names as HR writes them against the branch list: "KF Haji Online - Kemenag Kab. Demak" is
     * "KF KEMENAG KAB. DEMAK", "KC Bandung Pasirkaliki" is "KC BANDUNG PASIR KALIKI".
     */
    public static function office(?string $name): string
    {
        $name = mb_strtoupper(trim((string) $name));
        $name = preg_replace('/^KF\s+(HAJI\s+ONLINE\s*-\s*|HAJI\s+|FUNDING\s+)/u', 'KF ', $name);
        $name = preg_replace('/\bKAB\.?\s+/u', '', $name);

        return preg_replace('/[^\p{L}\p{N}]+/u', '', $name);
    }
}
