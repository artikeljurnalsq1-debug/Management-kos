<?php

namespace Tests\Feature;

use App\Models\Income;
use App\Models\Payment;
use App\Models\PaymentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_payment_with_cash(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeAdmin())
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'payment_method' => 'cash',
            ])
            ->assertRedirect('/payments');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'status' => 'pending',
        ]);
    }

    public function test_bank_transfer_requires_unique_code(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeAdmin())
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'payment_method' => 'bank_transfer',
            ])
            ->assertSessionHasErrors('unique_code');
    }

    public function test_qris_payment_requires_barcode_photo(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeAdmin())
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'payment_method' => 'qris',
            ])
            ->assertSessionHasErrors('qr_barcode');
    }

    public function test_verifying_payment_creates_income_and_marks_invoice_paid(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeAdmin())->post('/payments', [
            'invoice_id' => $invoice->id,
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'bank_transfer',
            'unique_code' => '1234567890',
        ]);

        $payment = Payment::first();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'unique_code' => '1234567890']);

        $this->actingAs($this->makeOwner())
            ->get('/payments/' . $payment->id . '/verify')
            ->assertRedirect();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'verified']);

        $this->assertDatabaseHas('incomes', [
            'payment_id' => $payment->id,
            'category' => 'rent',
            'amount' => 750000,
        ]);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
        ]);
    }

    public function test_partial_payment_marks_invoice_partial(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeAdmin())->post('/payments', [
            'invoice_id' => $invoice->id,
            'payment_date' => now()->toDateString(),
            'amount' => 500000,
            'payment_method' => 'bank_transfer',
            'unique_code' => '0987654321',
        ]);

        $payment = Payment::first();

        $this->actingAs($this->makeOwner())
            ->get('/payments/' . $payment->id . '/verify')
            ->assertRedirect();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'partial']);
    }

    public function test_rejecting_payment_does_not_create_income(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeAdmin())->post('/payments', [
            'invoice_id' => $invoice->id,
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'cash',
        ]);

        $payment = Payment::first();

        $this->actingAs($this->makeOwner())
            ->get('/payments/' . $payment->id . '/reject')
            ->assertRedirect();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'rejected']);
        $this->assertSame(0, Income::count());
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'unpaid']);
    }

    public function test_verified_payment_cannot_be_verified_twice(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'transaction_number' => 'TRX-TEST-0001',
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'cash',
            'status' => 'verified',
        ]);

        $this->actingAs($this->makeOwner())
            ->get('/payments/' . $payment->id . '/verify')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, Income::count());
    }

    public function test_admin_cannot_verify_or_reject_payment(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'transaction_number' => 'TRX-TEST-0002',
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'cash',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/' . $payment->id . '/verify')
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->get('/payments/' . $payment->id . '/reject')
            ->assertForbidden();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);
    }

    public function test_tenant_can_create_payment_for_own_invoice_with_auto_amount_and_date(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $invoice = $this->makeInvoice(['tenant' => $linked['tenant'], 'amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($linked['user'])
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_method' => 'cash',
                'proof' => \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect('/payments');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'tenant_id' => $linked['tenant']->id,
            'amount' => 750000,
            'payment_date' => now()->startOfDay()->toDateTimeString(),
            'status' => 'pending',
        ]);
    }

    public function test_tenant_payment_requires_proof(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $invoice = $this->makeInvoice(['tenant' => $linked['tenant']]);

        $this->actingAs($linked['user'])
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_method' => 'qris',
            ])
            ->assertSessionHasErrors('proof');
    }

    public function test_tenant_cannot_pay_others_invoice(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $other = $this->makeTenant();
        $otherInvoice = $this->makeInvoice(['tenant' => $other]);

        $this->actingAs($linked['user'])
            ->post('/payments', [
                'invoice_id' => $otherInvoice->id,
                'payment_method' => 'cash',
                'proof' => \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_tenant_only_sees_own_payments(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $ownInvoice = $this->makeInvoice(['tenant' => $linked['tenant']]);

        $this->makeActiveRental();
        $otherInvoice = $this->makeInvoice();

        $this->actingAs($linked['user'])
            ->post('/payments', [
                'invoice_id' => $ownInvoice->id,
                'payment_method' => 'cash',
                'proof' => \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ]);

        $this->actingAs($linked['user'])
            ->get('/payments')
            ->assertStatus(200)
            ->assertSee($ownInvoice->invoice_number)
            ->assertDontSee($otherInvoice->invoice_number);
    }

    public function test_payment_create_preselects_invoice_from_query_param(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $invoice = $this->makeInvoice(['tenant' => $linked['tenant']]);

        $this->actingAs($linked['user'])
            ->get('/payments/create?invoice_id=' . $invoice->id)
            ->assertStatus(200)
            ->assertSee('selected');
    }

    public function test_owner_can_update_payment_with_unique_code(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);
        $payment = Payment::first() ?? Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'transaction_number' => 'TRX-TEST-0003',
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'cash',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeOwner())
            ->put('/payments/' . $payment->id, [
                'payment_method' => 'bank_transfer',
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'unique_code' => '9876543210',
            ])
            ->assertRedirect('/payments/' . $payment->id);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'payment_method' => 'bank_transfer',
            'unique_code' => '9876543210',
        ]);
    }

    public function test_admin_cannot_access_payment_edit_and_update(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'transaction_number' => 'TRX-TEST-0004',
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'cash',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/' . $payment->id . '/edit')
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->put('/payments/' . $payment->id, [
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
            ])
            ->assertForbidden();
    }

    public function test_bank_transfer_requires_payment_account_when_accounts_exist(): void
    {
        PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_name' => 'Owner Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeOwner())
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'payment_method' => 'bank_transfer',
                'unique_code' => '1234567890',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
    }

    public function test_store_saves_payment_account_id(): void
    {
        $account = PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_name' => 'Owner Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeOwner())
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'payment_method' => 'bank_transfer',
                'unique_code' => '1234567890',
                'payment_account_id' => $account->id,
            ])
            ->assertRedirect('/payments');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'payment_account_id' => $account->id,
        ]);
    }

    public function test_owner_can_update_payment_account_id(): void
    {
        $account1 = PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_name' => 'Owner Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $account2 = PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank Mandiri',
            'account_name' => 'Owner Kos',
            'account_number' => '0987654321',
            'is_active' => true,
        ]);

        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'transaction_number' => 'TRX-TEST-0005',
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
            'payment_method' => 'bank_transfer',
            'payment_account_id' => $account1->id,
            'unique_code' => '1111111111',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeOwner())
            ->put('/payments/' . $payment->id, [
                'payment_method' => 'bank_transfer',
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'unique_code' => '2222222222',
                'payment_account_id' => $account2->id,
            ])
            ->assertRedirect('/payments/' . $payment->id);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'payment_account_id' => $account2->id,
        ]);
    }

    public function test_cash_payment_does_not_require_account(): void
    {
        $invoice = $this->makeInvoice(['amount' => 750000, 'total_amount' => 750000]);

        $this->actingAs($this->makeOwner())
            ->post('/payments', [
                'invoice_id' => $invoice->id,
                'payment_date' => now()->toDateString(),
                'amount' => 750000,
                'payment_method' => 'cash',
            ])
            ->assertRedirect('/payments');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'cash',
            'payment_account_id' => null,
        ]);
    }
}