<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/rooms')->assertRedirect('/login');
    }

    public function test_admin_can_access_management_pages(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/rooms')->assertStatus(200);
        $this->actingAs($admin)->get('/tenants')->assertStatus(200);
        $this->actingAs($admin)->get('/rentals')->assertStatus(200);
        $this->actingAs($admin)->get('/payments')->assertStatus(200);
    }

    public function test_admin_is_forbidden_from_owner_only_pages(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/invoices')->assertForbidden();
        $this->actingAs($admin)->get('/incomes')->assertForbidden();
        $this->actingAs($admin)->get('/expenses')->assertForbidden();
        $this->actingAs($admin)->get('/reports/finance')->assertForbidden();
        $this->actingAs($admin)->get('/users')->assertForbidden();
    }

    public function test_admin_is_forbidden_from_room_management_create_and_edit(): void
    {
        $room = $this->makeRoom();
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/rooms/create')->assertForbidden();
        $this->actingAs($admin)->post('/rooms', [
            'room_number' => 'K-1010',
            'price' => 1000000,
            'status' => 'available',
        ])->assertForbidden();
        $this->actingAs($admin)->get('/rooms/' . $room->id . '/edit')->assertForbidden();
    }

    public function test_owner_can_access_all_pages(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/dashboard')->assertStatus(200);
        $this->actingAs($owner)->get('/rooms')->assertStatus(200);
        $this->actingAs($owner)->get('/tenants')->assertStatus(200);
        $this->actingAs($owner)->get('/rentals')->assertStatus(200);
        $this->actingAs($owner)->get('/payments')->assertStatus(200);
        $this->actingAs($owner)->get('/invoices')->assertStatus(200);
        $this->actingAs($owner)->get('/incomes')->assertStatus(200);
        $this->actingAs($owner)->get('/expenses')->assertStatus(200);
        $this->actingAs($owner)->get('/reports/finance')->assertStatus(200);
        $this->actingAs($owner)->get('/users')->assertStatus(200);
    }

    public function test_tenant_can_access_tenant_menu_pages(): void
    {
        $this->actingAs($this->makeTenantUser())
            ->get('/dashboard')
            ->assertStatus(200);

        $this->actingAs($this->makeTenantUser())
            ->get('/rooms')
            ->assertStatus(200);

        $this->actingAs($this->makeTenantUser())
            ->get('/tenants')
            ->assertStatus(200);

        $this->actingAs($this->makeTenantUser())
            ->get('/rentals')
            ->assertStatus(200);

        $this->actingAs($this->makeTenantUser())
            ->get('/payments')
            ->assertStatus(200);

        $this->actingAs($this->makeTenantUser())
            ->get('/invoices')
            ->assertStatus(200);
    }

    public function test_tenant_is_forbidden_from_owner_only_pages(): void
    {
        $this->actingAs($this->makeTenantUser())
            ->get('/incomes')
            ->assertForbidden();

        $this->actingAs($this->makeTenantUser())
            ->get('/expenses')
            ->assertForbidden();

        $this->actingAs($this->makeTenantUser())
            ->get('/reports/finance')
            ->assertForbidden();

        $this->actingAs($this->makeTenantUser())
            ->get('/users')
            ->assertForbidden();

        $this->actingAs($this->makeTenantUser())
            ->get('/invoices/create')
            ->assertForbidden();
    }

    public function test_owner_can_access_users_page(): void
    {
        $this->actingAs($this->makeOwner())
            ->get('/users')
            ->assertStatus(200);
    }

    public function test_admin_cannot_access_users_page(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/users')
            ->assertForbidden();
    }

    public function test_owner_can_create_user(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/users', [
                'name' => 'Petugas Baru',
                'email' => 'petugas@kos.test',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'admin',
            ])
            ->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'petugas@kos.test',
            'role' => 'admin',
        ]);
    }
}