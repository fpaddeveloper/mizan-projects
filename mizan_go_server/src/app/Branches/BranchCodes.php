<?php

namespace App\Branches;

/**
 * Branch codes the bank's branch list replaced. The bank's own exports may still carry an old code,
 * so it is read as its new one.
 */
final class BranchCodes
{
    /** old code => new code */
    public const MERGED = [
        '20006' => '30314', // KC Makassar
        '20010' => '30169', // KC Palembang Transmart
        '30004' => '30131', // KCP Jakarta Tanjung Karang
        '30005' => '30206', // KCP Kelapa Gading
        '30020' => '20009', // KC Medan
        '30072' => '20008', // KC Lampung
        '30113' => '30009', // KCP Bintaro
        '30153' => '20004', // KC Semarang
        '30276' => '20016', // KC Purwokerto
    ];

    public static function canonical(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }
        $code = mb_strtoupper(trim($code));

        return self::MERGED[$code] ?? $code;
    }
}
