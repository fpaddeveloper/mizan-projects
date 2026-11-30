<?php

namespace App\Race;

use RuntimeException;

/** The uploaded CSV can't be imported. Nothing was saved. */
class RaceImportException extends RuntimeException
{
    /** @param list<string> $problems */
    public function __construct(string $message, public readonly array $problems = [])
    {
        parent::__construct($message);
    }
}
