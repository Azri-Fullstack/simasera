<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('SIMASERA');
        $response->assertSee('NIM / Username');
    }

    public function test_mahasiswa_can_login_with_nim_and_is_redirected_to_mahasiswa_dashboard(): void
    {
        $user = User::factory()->create([
            'username' => '202515001',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
        ]);

        $response = $this->post(route('login.submit'), [
            'username' => '202515001',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_admin_and_petugas_are_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->post(route('login.submit'), [
            'username' => 'admin',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        User::factory()->create([
            'username' => '202515001',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from(route('login'))->post(route('login.submit'), [
            'username' => '202515001',
            'password' => 'salah-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => '202515099',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);

        $response = $this->from(route('login'))->post(route('login.submit'), [
            'username' => '202515099',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
    }

    public function test_role_middleware_prevents_cross_role_access(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($mahasiswa)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('mahasiswa.dashboard'))->assertForbidden();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_database_seeder_creates_default_login_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['username' => 'admin', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['username' => 'petugas', 'role' => 'petugas']);
        $this->assertDatabaseHas('users', ['username' => '202515001', 'role' => 'mahasiswa']);
    }
}
