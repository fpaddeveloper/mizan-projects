<?php

return [
    // The HR employee file EmployeeSeeder reads (Emp ID, Full Name, Position, Divisi, Office). It holds personal
    // data, so it stays in the secrets folder (mounted read-only here) and never in the repository.
    'seed_file' => env('EMPLOYEE_SEED_FILE', '/run/secrets/mizan/Data Pegawai Oktober 2026_.xlsx'),
];
