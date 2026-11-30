<?php

namespace Database\Seeders;

use App\Models\ChatDesk;
use Illuminate\Database\Seeder;

// The helpdesk's desk, which holds the name employees see; the person is chosen in the admin panel
class ChatDeskSeeder extends Seeder
{
    public function run(): void
    {
        ChatDesk::firstOrCreate(['code' => 'HELP'], ['name' => 'Human Agent']);
    }
}
