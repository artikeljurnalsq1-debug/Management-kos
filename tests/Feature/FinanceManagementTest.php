<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_income(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/incomes', [
                'category' => 'laundry',
                'date' => now()->toDateString(),
                'amount' => 50000,
                'description' => 'Cuci sepatu',
            ])
            ->assertRedirect('/incomes');

        $this->assertDatabaseHas('incomes', [
            'category' => 'laundry',
            'amount' => 50000,
        ]);
    }

    public function test_owner_can_record_expense(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/expenses', [
                'category' => 'electricity',
                'date' => now()->toDateString(),
                'amount' => 200000,
                'vendor' => 'PLN',
                'description' => 'Token listrik',
            ])
            ->assertRedirect('/expenses');

        $this->assertDatabaseHas('expenses', [
            'category' => 'electricity',
            'amount' => 200000,
        ]);
    }

    public function test_admin_is_forbidden_from_incomes_expenses_and_reports(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/incomes')->assertForbidden();
        $this->actingAs($admin)->get('/expenses')->assertForbidden();
        $this->actingAs($admin)->get('/reports/rooms')->assertForbidden();
        $this->actingAs($admin)->get('/reports/tenants')->assertForbidden();
        $this->actingAs($admin)->get('/reports/payments')->assertForbidden();
        $this->actingAs($admin)->get('/reports/finance')->assertForbidden();
    }

    public function test_dashboard_renders_for_admin(): void
    {
        $rental = $this->makeActiveRental();
        $this->makeInvoice(['rental' => $rental]);

        $this->actingAs($this->makeAdmin())
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Kamar Tersedia');
    }

    public function test_dashboard_renders_for_tenant_user(): void
    {
        $this->makeActiveRental();

        $this->actingAs($this->makeTenantUser())
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Kamar Belum Terisi');
    }

    public function test_reports_render_for_owner(): void
    {
        $this->makeActiveRental();

        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/reports/rooms')->assertStatus(200);
        $this->actingAs($owner)->get('/reports/tenants')->assertStatus(200);
        $this->actingAs($owner)->get('/reports/payments')->assertStatus(200);
        $this->actingAs($owner)->get('/reports/finance')->assertStatus(200);
    }
}