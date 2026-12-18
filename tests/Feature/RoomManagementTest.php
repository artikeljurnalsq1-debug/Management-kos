<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/rooms')->assertRedirect('/login');
    }

    public function test_admin_can_view_room_index(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/rooms')
            ->assertStatus(200)
            ->assertSee('Kamar');
    }

    public function test_owner_can_create_room(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/rooms', [
                'room_number' => 'K-1010',
                'floor' => '1',
                'room_type' => 'VIP',
                'price' => 1000000,
                'status' => 'available',
            ])
            ->assertRedirect('/rooms');

        $this->assertDatabaseHas('rooms', [
            'room_number' => 'K-1010',
            'price' => 1000000,
            'status' => 'available',
        ]);
    }

    public function test_admin_cannot_create_room(): void
    {
        $this->actingAs($this->makeAdmin())
            ->post('/rooms', [
                'room_number' => 'K-1010',
                'floor' => '1',
                'room_type' => 'VIP',
                'price' => 1000000,
                'status' => 'available',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('rooms', ['room_number' => 'K-1010']);
    }

    public function test_tenant_can_view_rooms(): void
    {
        $room = $this->makeRoom(['room_number' => 'K-2001']);

        $this->actingAs($this->makeTenantUser())
            ->get('/rooms')
            ->assertStatus(200)
            ->assertSee('K-2001');

        $this->actingAs($this->makeTenantUser())
            ->get('/rooms/' . $room->id)
            ->assertStatus(200);
    }

    public function test_room_number_must_be_unique(): void
    {
        Room::create([
            'room_number' => 'K-9999',
            'price' => 500000,
            'status' => 'available',
        ]);

        $this->actingAs($this->makeOwner())
            ->post('/rooms', [
                'room_number' => 'K-9999',
                'price' => 500000,
                'status' => 'available',
            ])
            ->assertSessionHasErrors('room_number');
    }

    public function test_owner_can_update_room(): void
    {
        $room = $this->makeRoom();

        $this->actingAs($this->makeOwner())
            ->put('/rooms/' . $room->id, [
                'room_number' => $room->room_number,
                'floor' => '2',
                'room_type' => 'Deluxe',
                'price' => 900000,
                'status' => 'maintenance',
            ])
            ->assertRedirect('/rooms');

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'floor' => '2',
            'price' => 900000,
            'status' => 'maintenance',
        ]);
    }

    public function test_admin_cannot_update_or_delete_room(): void
    {
        $room = $this->makeRoom();

        $this->actingAs($this->makeAdmin())
            ->get('/rooms/' . $room->id . '/edit')
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->put('/rooms/' . $room->id, [
                'room_number' => $room->room_number,
                'price' => 900000,
                'status' => 'maintenance',
            ])
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->delete('/rooms/' . $room->id)
            ->assertForbidden();

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    public function test_occupied_room_cannot_be_deleted(): void
    {
        $room = $this->makeRoom(['status' => 'occupied']);

        $this->actingAs($this->makeOwner())
            ->delete('/rooms/' . $room->id)
            ->assertRedirect('/rooms');

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    public function test_available_room_can_be_deleted(): void
    {
        $room = $this->makeRoom(['status' => 'available']);

        $this->actingAs($this->makeOwner())
            ->delete('/rooms/' . $room->id)
            ->assertRedirect('/rooms');

        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }
}