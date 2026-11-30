<?php

namespace App\Dashboard;

/** Tile colors in the app's Rive file; the app picks one by its key. */
enum CategoryColor: string
{
    case GREEN = 'green';
    case TEAL = 'teal';
    case BLUE = 'blue';
    case PURPLE = 'purple';
    case PINK = 'pink';
    case ORANGE = 'orange';
    case YELLOW = 'yellow';
    case RED = 'red';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Same shades as the app (lib/features/dashboard/presentation/category_style.dart). */
    public function hex(): string
    {
        return match ($this) {
            self::GREEN => '#17B26A',
            self::TEAL => '#0FA5AB',
            self::BLUE => '#2563EB',
            self::PURPLE => '#6D5BD0',
            self::PINK => '#C2417A',
            self::ORANGE => '#D97706',
            self::YELLOW => '#E9B44C',
            self::RED => '#D92D20',
        };
    }

    /** Same category, same color, until an admin picks one. */
    public static function guess(string $category): self
    {
        $cases = self::cases();

        return $cases[crc32(mb_strtolower($category)) % count($cases)];
    }
}
