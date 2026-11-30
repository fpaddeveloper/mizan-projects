<?php

namespace App\Employees;

/** One employee from the HR file. */
final readonly class EmployeeRow
{
    public function __construct(
        public int $line,
        public string $nip,
        /** As the HR file writes it, with its dots */
        public string $nipFormatted,
        public string $name,
        public ?string $jobTitle,
        public ?string $division,
        public string $office,
    ) {}
}
