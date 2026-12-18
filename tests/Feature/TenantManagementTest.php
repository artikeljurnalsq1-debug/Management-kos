<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_tenant(): void
    {
        $this->actingAs($this->makeAdmin())
            ->post('/tenants', [
                'name' => 'Budi Santoso',
                'identity_number' => '3201234567890001',
                'birth_date' => '2000-01-15',
                'phone' => '081234567890',
                'email' => 'budi@example.com',
                'gender' => 'male',
                'address' => 'Jl. Melati No. 1',
                'status' => 'active',
            ])
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', ['identity_number' => '3201234567890001']);
    }

    public function test_identity_number_must_be_unique(): void
    {
        $this->makeTenant(['identity_number' => '3201111111111111']);

        $this->actingAs($this->makeAdmin())
            ->post('/tenants', [
                'name' => 'Dedi',
                'identity_number' => '3201111111111111',
                'phone' => '081211223344',
                'gender' => 'male',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('identity_number');
    }

    public function test_owner_can_update_tenant(): void
    {
        $tenant = $this->makeTenant();

        $this->actingAs($this->makeOwner())
            ->put('/tenants/' . $tenant->id, [
                'name' => 'Nama Baru',
                'identity_number' => $tenant->identity_number,
                'birth_date' => '1998-05-20',
                'phone' => '085555555555',
                'gender' => 'male',
                'status' => 'inactive',
            ])
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'Nama Baru',
            'status' => 'inactive',
        ]);
    }

    public function test_admin_can_update_tenant(): void
    {
        $tenant = $this->makeTenant();

        $this->actingAs($this->makeAdmin())
            ->put('/tenants/' . $tenant->id, [
                'name' => 'Nama Admin',
                'identity_number' => $tenant->identity_number,
                'phone' => '085555555555',
                'gender' => 'male',
                'status' => 'inactive',
            ])
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'Nama Admin',
            'status' => 'inactive',
        ]);
    }

    public function test_admin_cannot_delete_tenant_with_active_rental(): void
    {
        $tenant = $this->makeTenant();
        $this->makeActiveRental(['tenant' => $tenant]);

        $this->actingAs($this->makeAdmin())
            ->delete('/tenants/' . $tenant->id)
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id]);
    }

    public function test_admin_can_delete_tenant_without_rental(): void
    {
        $tenant = $this->makeTenant();

        $this->actingAs($this->makeAdmin())
            ->delete('/tenants/' . $tenant->id)
            ->assertRedirect('/tenants');

        $this->assertDatabaseMissing('tenants', ['id' => $tenant->id]);
    }

    public function test_tenant_can_create_own_profile_and_gets_linked(): void
    {
        $user = $this->makeTenantUser();

        $this->actingAs($user)
            ->post('/tenants', [
                'name' => 'Saya Penyewa',
                'identity_number' => '3201234567890099',
                'phone' => '081234567890',
                'gender' => 'female',
            ])
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', [
            'name' => 'Saya Penyewa',
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function test_tenant_can_update_own_profile_but_not_others(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $other = $this->makeTenant();

        $this->actingAs($linked['user'])
            ->put('/tenants/' . $linked['tenant']->id, [
                'name' => 'Profil Saya Diperbarui',
                'identity_number' => $linked['tenant']->identity_number,
                'phone' => '081111111111',
                'gender' => 'male',
            ])
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', [
            'id' => $linked['tenant']->id,
            'name' => 'Profil Saya Diperbarui',
        ]);

        $this->actingAs($linked['user'])
            ->put('/tenants/' . $other->id, [
                'name' => 'Orang Lain',
                'identity_number' => $other->identity_number,
                'status' => 'active',
            ])
            ->assertForbidden();

        $this->actingAs($linked['user'])
            ->get('/tenants/' . $other->id)
            ->assertForbidden();
    }

    public function test_tenant_cannot_delete_tenant(): void
    {
        $linked = $this->makeLinkedTenantUser();

        $this->actingAs($linked['user'])
            ->delete('/tenants/' . $linked['tenant']->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tenants', ['id' => $linked['tenant']->id]);
    }

    public function test_tenant_only_sees_own_profile_in_index(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $other = $this->makeTenant(['name' => 'Penghuni Lain Yang Berbeda']);

        $this->actingAs($linked['user'])
            ->get('/tenants')
            ->assertStatus(200)
            ->assertSee($linked['tenant']->name)
            ->assertDontSee($other->name);
    }

    public function test_owner_cannot_delete_tenant_with_active_rental(): void
    {
        $tenant = $this->makeTenant();
        $this->makeActiveRental(['tenant' => $tenant]);

        $this->actingAs($this->makeOwner())
            ->delete('/tenants/' . $tenant->id)
            ->assertRedirect('/tenants');

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id]);
    }

    public function test_owner_can_delete_tenant_without_rental(): void
    {
        $tenant = $this->makeTenant();

        $this->actingAs($this->makeOwner())
            ->delete('/tenants/' . $tenant->id)
            ->assertRedirect('/tenants');

        $this->assertDatabaseMissing('tenants', ['id' => $tenant->id]);
    }
}