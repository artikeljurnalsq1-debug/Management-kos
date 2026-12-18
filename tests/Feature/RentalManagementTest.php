<?php

namespace Tests\Feature;

use App\Models\Rental;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_rental_marks_room_as_occupied(): void
    {
        $room = $this->makeRoom();
        $tenant = $this->makeTenant();

        $this->actingAs($this->makeAdmin())
            ->post('/rentals', [
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addYear()->toDateString(),
                'rent_price' => $room->price,
                'deposit' => 500000,
            ])
            ->assertRedirect('/rentals');

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'occupied',
        ]);

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('rentals', [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
        ]);
    }

    public function test_rental_cannot_be_created_on_occupied_room(): void
    {
        $room = $this->makeRoom();
        $this->makeActiveRental(['room' => $room]);

        $this->actingAs($this->makeAdmin())
            ->from('/rentals')
            ->post('/rentals', [
                'tenant_id' => $this->makeTenant()->id,
                'room_id' => $room->id,
                'start_date' => now()->toDateString(),
                'rent_price' => $room->price,
            ])
            ->assertRedirect('/rentals')
            ->assertSessionHas('error');
    }

    public function test_owner_can_complete_rental_frees_the_room(): void
    {
        $rental = $this->makeActiveRental();
        $room = $rental->room;

        $this->actingAs($this->makeOwner())
            ->put('/rentals/' . $rental->id, [
                'tenant_id' => $rental->tenant_id,
                'room_id' => $rental->room_id,
                'start_date' => $rental->start_date->toDateString(),
                'end_date' => now()->toDateString(),
                'rent_price' => $rental->rent_price,
                'deposit' => $rental->deposit,
                'status' => 'completed',
            ])
            ->assertRedirect('/rentals');

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'available',
        ]);

        $this->assertDatabaseHas('tenants', [
            'id' => $rental->tenant_id,
            'status' => 'inactive',
        ]);
    }

    public function test_admin_cannot_update_or_delete_rental(): void
    {
        $rental = $this->makeActiveRental();

        $this->actingAs($this->makeAdmin())
            ->get('/rentals/' . $rental->id . '/edit')
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->put('/rentals/' . $rental->id, [
                'tenant_id' => $rental->tenant_id,
                'room_id' => $rental->room_id,
                'start_date' => $rental->start_date->toDateString(),
                'rent_price' => $rental->rent_price,
                'status' => 'completed',
            ])
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->delete('/rentals/' . $rental->id)
            ->assertForbidden();

        $this->assertDatabaseHas('rentals', ['id' => $rental->id]);
    }

    public function test_deleting_active_rental_releases_room(): void
    {
        $rental = $this->makeActiveRental();
        $room = $rental->room;

        $this->actingAs($this->makeOwner())
            ->delete('/rentals/' . $rental->id)
            ->assertRedirect('/rentals');

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'available']);
        $this->assertDatabaseMissing('rentals', ['id' => $rental->id]);
    }

    public function test_tenant_can_create_rental_with_auto_price_for_own_profile(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $room = $this->makeRoom();

        $this->actingAs($linked['user'])
            ->post('/rentals', [
                'room_id' => $room->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(3)->toDateString(),
                'rent_price' => 1,
                'deposit' => 999000,
                'notes' => 'Catatan rahasia',
            ])
            ->assertRedirect('/rentals');

        $this->assertDatabaseHas('rentals', [
            'tenant_id' => $linked['tenant']->id,
            'room_id' => $room->id,
            'rent_price' => $room->price,
            'deposit' => 0,
            'notes' => null,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'occupied']);
    }

    public function test_tenant_rental_duration_must_be_at_least_one_month(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $room = $this->makeRoom();

        $this->actingAs($linked['user'])
            ->post('/rentals', [
                'room_id' => $room->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addWeek()->toDateString(),
                'rent_price' => $room->price,
            ])
            ->assertSessionHasErrors('end_date');
    }

    public function test_tenant_only_sees_own_rentals(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $ownRoom = $this->makeRoom(['room_number' => 'K-OWN1']);
        $other = $this->makeTenant(['name' => 'Nama Penyewa Lainnya']);

        Rental::create([
            'tenant_id' => $linked['tenant']->id,
            'room_id' => $ownRoom->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'rent_price' => $ownRoom->price,
            'status' => 'active',
        ]);

        $this->makeActiveRental(['tenant' => $other, 'room' => $this->makeRoom(['room_number' => 'K-OTH1'])]);

        $this->actingAs($linked['user'])
            ->get('/rentals')
            ->assertStatus(200)
            ->assertSee('K-OWN1')
            ->assertDontSee('K-OTH1');
    }

    public function test_tenant_cannot_update_or_delete_rental(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $rental = $this->makeActiveRental(['tenant' => $linked['tenant']]);

        $this->actingAs($linked['user'])
            ->get('/rentals/' . $rental->id . '/edit')
            ->assertForbidden();

        $this->actingAs($linked['user'])
            ->put('/rentals/' . $rental->id, [
                'tenant_id' => $rental->tenant_id,
                'room_id' => $rental->room_id,
                'start_date' => $rental->start_date->toDateString(),
                'rent_price' => $rental->rent_price,
                'status' => 'completed',
            ])
            ->assertForbidden();

        $this->actingAs($linked['user'])
            ->delete('/rentals/' . $rental->id)
            ->assertForbidden();
    }

    public function test_tenant_rental_requires_own_profile_first(): void
    {
        $user = $this->makeTenantUser();
        $room = $this->makeRoom();

        $this->actingAs($user)
            ->get('/rentals/create')
            ->assertRedirect('/tenants/create');
    }
}