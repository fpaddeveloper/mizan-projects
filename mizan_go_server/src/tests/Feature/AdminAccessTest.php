<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_role_user_tidak_bisa_masuk_admin(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'u@test.id', 'role' => Role::User]);

        $this->actingAs($user)->get('/users')->assertForbidden();
    }

    public function test_user_nonaktif_tidak_bisa_masuk_admin(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'a@test.id', 'role' => Role::Admin, 'is_active' => false]);

        $this->actingAs($user)->get('/users')->assertForbidden();
    }

    public function test_admin_bisa_membuka_halaman_admin(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        foreach (['/dashboard', '/users', '/users/create', '/branches', '/profile'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admin_tidak_bisa_edit_super_admin(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $super = User::create(['name' => 'Super', 'email' => 'super@test.id', 'role' => Role::SuperAdmin]);

        $this->actingAs($admin)->get("/users/{$super->id}/edit")->assertForbidden();
    }
}
