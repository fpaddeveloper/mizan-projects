<?php

namespace App\Dashboard;

enum MaintenanceAction: string
{
    case TAKEDOWN = 'takedown';
    case AUTO_TAKEDOWN = 'auto_takedown';
    case FINISH = 'finish';
    // One of several maintainers tapped Finish; the dashboard waits for the others
    case CHECK = 'check';

    public function label(): string
    {
        return match ($this) {
            self::TAKEDOWN => 'Taken down',
            self::AUTO_TAKEDOWN => 'Daily takedown',
            self::FINISH => 'Finished',
            self::CHECK => 'Checked',
        };
    }
}
