<?php

namespace App\Dashboard;

use RuntimeException;

/** The uploaded dashboard CSV can't be imported. Nothing was saved. */
class DashboardImportException extends RuntimeException
{
    /** @param list<string> $problems */
    public function __construct(string $message, public readonly array $problems = [])
    {
        parent::__construct($message);
    }
}
