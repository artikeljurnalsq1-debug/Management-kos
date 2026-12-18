<?php

namespace Tests;

use App\Models\Invoice;
use App\Models\Rental;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function makeOwner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    protected function makeTenantUser(): User
    {
        return User::factory()->create(['role' => 'tenant']);
    }

    protected function makeLinkedTenantUser(): array
    {
        $tenant = $this->makeTenant();
        $user = $this->makeTenantUser();
        $tenant->update(['user_id' => $user->id]);

        return ['user' => $user, 'tenant' => $tenant];
    }

    protected function makeRoom(array $attributes = []): Room
    {
        return Room::create($attributes + [
            'room_number' => 'K-' . fake()->unique()->numerify('####'),
            'floor' => '1',
            'room_type' => 'Standar',
            'price' => 750000,
            'status' => 'available',
        ]);
    }

    protected function makeTenant(array $attributes = []): Tenant
    {
        return Tenant::create($attributes + [
            'name' => fake()->name(),
            'identity_number' => fake()->unique()->numerify('################'),
            'phone' => fake()->phoneNumber(),
            'gender' => 'male',
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->address(),
            'status' => 'active',
        ]);
    }

    protected function makeActiveRental(array $attributes = []): Rental
    {
        $room = $attributes['room'] ?? $this->makeRoom();
        $room->update(['status' => 'occupied']);
        $tenant = $attributes['tenant'] ?? $this->makeTenant();

        return Rental::create($attributes + [
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
            'rent_price' => $room->price,
            'deposit' => 500000,
            'status' => 'active',
        ]);
    }

    protected function makeInvoice(array $attributes = []): Invoice
    {
        $tenant = $attributes['tenant'] ?? null;
        $rental = $attributes['rental'] ?? $this->makeActiveRental($tenant ? ['tenant' => $tenant] : []);
        $amount = (float) ($attributes['amount'] ?? $rental->rent_price);

        return Invoice::create($attributes + [
            'rental_id' => $rental->id,
            'tenant_id' => $rental->tenant_id,
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'billing_period' => now()->format('Y-m'),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => $amount,
            'late_fee' => 0,
            'total_amount' => $amount,
            'status' => 'unpaid',
        ]);
    }
}