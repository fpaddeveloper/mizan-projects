<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pengaman: tes menghapus isi database, jadi hanya boleh jalan di SQLite memory
        $db = config('database.default');
        if ($db !== 'sqlite' || config("database.connections.$db.database") !== ':memory:') {
            throw new RuntimeException("Tes dihentikan: database aktif adalah '$db', bukan sqlite :memory:.");
        }
    }
}
