<?php

namespace Tests\Feature\Auth;

use App\Models\RegistrationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeCode(string $role = 'tenant', array $attrs = []): RegistrationCode
    {
        return RegistrationCode::create($attrs + [
            'code' => 'TESTCODE' . strtoupper($role),
            'role' => $role,
            'expires_at' => now()->addDays(7),
            'created_by' => User::factory()->create(['role' => 'owner'])->id,
        ]);
    }

    public function test_register_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200)->assertSee('Daftar Akun Baru')->assertSee('Owner')->assertSee('Penyewa');
    }

    public function test_user_can_register_with_valid_code(): void
    {
        $this->makeCode('tenant');

        $response = $this->post('/register', [
            'name' => 'Pendaftar Baru',
            'email' => 'pendaftar@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'tenant',
            'code' => 'TESTCODETENANT',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'pendaftar@kos.test',
            'role' => 'tenant',
        ]);

        $this->assertDatabaseHas('registration_codes', [
            'code' => 'TESTCODETENANT',
            'used_by_user_id' => User::where('email', 'pendaftar@kos.test')->first()->id,
        ]);
    }

    public function test_user_can_register_as_admin_with_admin_code(): void
    {
        $this->makeCode('admin');

        $this->post('/register', [
            'name' => 'Admin Baru',
            'email' => 'adminbaru@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'code' => 'TESTCODEADMIN',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', ['email' => 'adminbaru@kos.test', 'role' => 'admin']);
    }

    public function test_user_can_register_as_owner_with_owner_code(): void
    {
        $this->makeCode('owner');

        $this->post('/register', [
            'name' => 'Owner Baru',
            'email' => 'ownerbaru@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner',
            'code' => 'TESTCODEOWNER',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', ['email' => 'ownerbaru@kos.test', 'role' => 'owner']);
    }

    public function test_registration_rejects_invalid_code(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pendaftar',
            'email' => 'invalidcode@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'tenant',
            'code' => 'TIDAKADA',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'invalidcode@kos.test']);
    }

    public function test_registration_rejects_code_for_wrong_role(): void
    {
        $this->makeCode('tenant');

        $response = $this->post('/register', [
            'name' => 'Pendaftar',
            'email' => 'wrongrole@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'code' => 'TESTCODETENANT',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_registration_rejects_already_used_code(): void
    {
        $existing = User::factory()->create(['role' => 'tenant']);
        $this->makeCode('tenant', ['used_by_user_id' => $existing->id, 'used_at' => now()]);

        $response = $this->post('/register', [
            'name' => 'Pendaftar',
            'email' => 'usedcode@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'tenant',
            'code' => 'TESTCODETENANT',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_registration_rejects_expired_code(): void
    {
        $this->makeCode('tenant', ['expires_at' => now()->subDay()]);

        $response = $this->post('/register', [
            'name' => 'Pendaftar',
            'email' => 'expired@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'tenant',
            'code' => 'TESTCODETENANT',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_registration_requires_code_and_confirm_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pendaftar',
            'email' => 'no@kos.test',
            'password' => 'password123',
            'password_confirmation' => 'password456',
            'role' => 'tenant',
        ]);

        $response->assertSessionHasErrors(['code', 'password']);
    }
}