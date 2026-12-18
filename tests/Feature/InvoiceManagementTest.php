<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_invoice(): void
    {
        $rental = $this->makeActiveRental();

        $this->actingAs($this->makeOwner())
            ->post('/invoices', [
                'tenant_name' => $rental->tenant->name,
                'invoice_number' => 'TGH-2026-0001',
                'billing_period' => now()->format('Y-m'),
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'amount' => $rental->rent_price,
                'late_fee' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invoices', [
            'rental_id' => $rental->id,
            'tenant_id' => $rental->tenant_id,
            'invoice_number' => 'TGH-2026-0001',
            'status' => 'unpaid',
            'total_amount' => $rental->rent_price,
        ]);
    }

    public function test_invoice_number_must_be_unique(): void
    {
        $rental = $this->makeActiveRental();
        $this->makeInvoice(['invoice_number' => 'TGH-2026-9999']);

        $this->actingAs($this->makeOwner())
            ->post('/invoices', [
                'tenant_name' => $rental->tenant->name,
                'invoice_number' => 'TGH-2026-9999',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'amount' => 750000,
            ])
            ->assertSessionHasErrors('invoice_number');
    }

    public function test_invoice_requires_existing_tenant_name(): void
    {
        $rental = $this->makeActiveRental();

        $this->actingAs($this->makeOwner())
            ->post('/invoices', [
                'tenant_name' => 'Orang Tidak Ada',
                'invoice_number' => 'TGH-2026-7777',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'amount' => 750000,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('invoices', ['invoice_number' => 'TGH-2026-7777']);
    }

    public function test_admin_is_forbidden_from_invoices(): void
    {
        $rental = $this->makeActiveRental();

        $this->actingAs($this->makeAdmin())
            ->get('/invoices')
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->post('/invoices', [
                'tenant_name' => $rental->tenant->name,
                'invoice_number' => 'TGH-2026-1000',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'amount' => 750000,
            ])
            ->assertForbidden();
    }

    public function test_overdue_command_marks_expired_invoices(): void
    {
        $this->makeInvoice(['due_date' => now()->subDay()->toDateString()]);
        $this->makeInvoice(['due_date' => now()->addDay()->toDateString()]);

        Artisan::call('invoices:mark-overdue');

        $this->assertSame(1, Invoice::where('status', 'overdue')->count());
        $this->assertSame(1, Invoice::where('status', 'unpaid')->count());
    }

    public function test_overdue_command_does_not_touch_paid_invoices(): void
    {
        $this->makeInvoice([
            'due_date' => now()->subDay()->toDateString(),
            'status' => 'paid',
        ]);

        Artisan::call('invoices:mark-overdue');

        $this->assertSame(0, Invoice::where('status', 'overdue')->count());
        $this->assertSame(1, Invoice::where('status', 'paid')->count());
    }

    public function test_tenant_sees_own_invoices_and_unpaid_notification(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $invoice = $this->makeInvoice(['tenant' => $linked['tenant']]);

        $this->actingAs($linked['user'])
            ->get('/invoices')
            ->assertStatus(200)
            ->assertSee($invoice->invoice_number)
            ->assertSee('belum dibayar');

        $this->actingAs($linked['user'])
            ->get('/invoices/' . $invoice->id)
            ->assertStatus(200);
    }

    public function test_tenant_cannot_see_others_invoices(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $other = $this->makeTenant();
        $otherInvoice = $this->makeInvoice(['tenant' => $other]);

        $this->actingAs($linked['user'])
            ->get('/invoices')
            ->assertStatus(200)
            ->assertDontSee($otherInvoice->invoice_number);

        $this->actingAs($linked['user'])
            ->get('/invoices/' . $otherInvoice->id)
            ->assertForbidden();
    }

    public function test_tenant_is_forbidden_from_creating_invoice(): void
    {
        $linked = $this->makeLinkedTenantUser();

        $this->actingAs($linked['user'])
            ->get('/invoices/create')
            ->assertForbidden();

        $this->actingAs($linked['user'])
            ->post('/invoices', [
                'tenant_name' => $linked['tenant']->name,
                'invoice_number' => 'TGH-TENANT-0001',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'amount' => 750000,
            ])
            ->assertForbidden();
    }

    public function test_tenant_and_admin_cannot_update_invoice_status(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->makeAdmin())
            ->patch('/invoices/' . $invoice->id . '/status', ['status' => 'paid'])
            ->assertForbidden();

        $linked = $this->makeLinkedTenantUser();
        $ownInvoice = $this->makeInvoice(['tenant' => $linked['tenant']]);

        $this->actingAs($linked['user'])
            ->patch('/invoices/' . $ownInvoice->id . '/status', ['status' => 'paid'])
            ->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'unpaid']);
        $this->assertDatabaseHas('invoices', ['id' => $ownInvoice->id, 'status' => 'unpaid']);
    }

    public function test_only_owner_sees_update_status_form_on_invoice_show(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->makeOwner())
            ->get('/invoices/' . $invoice->id)
            ->assertStatus(200)
            ->assertSee('Update Status');

        $this->actingAs($this->makeAdmin())
            ->get('/invoices/' . $invoice->id)
            ->assertForbidden();
    }

    public function test_tenant_sees_pay_button_on_unpaid_invoice_and_not_on_paid(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $paid = $this->makeInvoice(['tenant' => $linked['tenant'], 'status' => 'paid']);

        $this->actingAs($linked['user'])
            ->get('/invoices/' . $paid->id)
            ->assertStatus(200)
            ->assertDontSee('Bayar Tagihan Ini')
            ->assertDontSee('Update Status');

        $unpaid = $this->makeInvoice(['tenant' => $linked['tenant']]);

        $this->actingAs($linked['user'])
            ->get('/invoices/' . $unpaid->id)
            ->assertStatus(200)
            ->assertSee('Bayar Tagihan Ini')
            ->assertSee('/payments/create?invoice_id=' . $unpaid->id)
            ->assertDontSee('Update Status');
    }
}