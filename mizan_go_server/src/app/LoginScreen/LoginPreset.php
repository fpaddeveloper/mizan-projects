<?php

namespace App\LoginScreen;

/**
 * The illustrations the app can draw behind the login greeting
 * (design/login/v3 in mizan_go_mobile). The first four follow the time of day;
 * the others are event themes. Keys, colors and text match `LoginArt` and its
 * presets in the app, so the admin preview looks like the phone.
 */
enum LoginPreset: string
{
    case Morning = 'morning';
    case Noon = 'noon';
    case Dusk = 'dusk';
    case Night = 'night';
    case Ramadan = 'ramadan';
    case Nyepi = 'nyepi';
    case Imlek = 'imlek';

    /** No drawing, only the color: used with an admin's template and its uploaded illustration. */
    case Plain = 'plain';

    public function label(): string
    {
        return match ($this) {
            self::Morning => 'Morning',
            self::Noon => 'Afternoon',
            self::Dusk => 'Evening',
            self::Night => 'Night',
            self::Ramadan => 'Ramadan',
            self::Nyepi => 'Nyepi',
            self::Imlek => 'Imlek',
            self::Plain => 'Plain color',
        };
    }

    public function isTimeOfDay(): bool
    {
        return in_array($this, [self::Morning, self::Noon, self::Dusk, self::Night], true);
    }

    /** When the app shows a time-of-day look, in the phone's time. */
    public function hours(): ?string
    {
        return match ($this) {
            self::Morning => '04:00 to 11:00',
            self::Noon => '11:00 to 15:00',
            self::Dusk => '15:00 to 18:00',
            self::Night => '18:00 to 04:00',
            default => null,
        };
    }

    public function background(): string
    {
        return match ($this) {
            self::Morning => '#F6C65B',
            self::Noon => '#14B8BF',
            self::Dusk => '#F08A5D',
            self::Night => '#0B1F44',
            self::Ramadan => '#0E3B43',
            self::Nyepi => '#23264F',
            self::Imlek => '#B8282B',
            self::Plain => '#0B1F44',
        };
    }

    /** Arrow on the Log in button. */
    public function accent(): string
    {
        return match ($this) {
            self::Morning, self::Ramadan, self::Imlek, self::Plain => '#E9B44C',
            self::Noon => '#6BD6DA',
            self::Dusk => '#F6AA86',
            self::Night => '#7FE3E2',
            self::Nyepi => '#F6C65B',
        };
    }

    public function headline(): string
    {
        return match ($this) {
            self::Morning => "Good\nmorning.",
            self::Noon => "Good\nafternoon.",
            self::Dusk, self::Night => "Good\nevening.",
            self::Ramadan => "Ramadan\nMubarak.",
            self::Nyepi => "Selamat\nNyepi.",
            self::Imlek => "Gong Xi\nFa Cai.",
            self::Plain => "Hello\nthere.",
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::Morning => 'Fresh start. Make every sale count.',
            self::Noon => 'Halfway there. Keep the pace.',
            self::Dusk => 'Wrap up strong before the day closes.',
            self::Night => 'Thanks for today’s work. Rest well.',
            self::Ramadan => 'Selamat menunaikan ibadah puasa.',
            self::Nyepi => 'Tahun Baru Saka {saka}. Damai untuk semua.',
            self::Imlek => 'Semoga tahun ini makin sukses.',
            self::Plain => 'Make every sale count.',
        };
    }

    /** Right column of the date row; the app fills in the value itself when the admin leaves it empty. */
    public function dateLabel(): string
    {
        return match ($this) {
            self::Nyepi => 'SAKA',
            self::Imlek => 'IMLEK',
            default => 'HIJRI',
        };
    }

    /** @return array<string, string> value => label; the plain one only comes with a template */
    public static function options(bool $timeOfDay): array
    {
        $out = [];
        foreach (self::cases() as $preset) {
            if ($preset !== self::Plain && $preset->isTimeOfDay() === $timeOfDay) {
                $out[$preset->value] = $preset->label();
            }
        }

        return $out;
    }
}
