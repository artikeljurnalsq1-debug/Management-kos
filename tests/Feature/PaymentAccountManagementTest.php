<?php

namespace Tests\Feature;

use App\Models\PaymentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PaymentAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_bank_transfer_account(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/payment-accounts', [
                'method' => 'bank_transfer',
                'bank_name' => 'Bank BCA',
                'account_name' => 'Owner Kos',
                'account_number' => '1234567890',
                'description' => 'Transfer antar bank',
                'is_active' => '1',
            ])
            ->assertRedirect('/payment-accounts');

        $this->assertDatabaseHas('payment_accounts', [
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);
    }

    public function test_bank_transfer_account_requires_account_number(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/payment-accounts', [
                'method' => 'bank_transfer',
                'bank_name' => 'Bank BCA',
                'account_name' => 'Owner Kos',
            ])
            ->assertSessionHasErrors('account_number');
    }

    public function test_owner_can_create_qris_account_with_photo(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/payment-accounts', [
                'method' => 'qris',
                'account_name' => 'Kos Management',
                'qr_barcode' => UploadedFile::fake()->create('qris.png', 64, 'image/png'),
                'is_active' => '1',
            ])
            ->assertRedirect('/payment-accounts');

        $this->assertDatabaseHas('payment_accounts', [
            'method' => 'qris',
            'account_name' => 'Kos Management',
            'is_active' => true,
        ]);
        $this->assertNotNull(PaymentAccount::where('method', 'qris')->first()->qr_barcode);
    }

    public function test_qris_account_requires_photo_on_create(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/payment-accounts', [
                'method' => 'qris',
                'account_name' => 'Kos Management',
            ])
            ->assertSessionHasErrors('qr_barcode');
    }

    public function test_owner_can_update_account_number(): void
    {
        $account = PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_name' => 'Owner Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $this->actingAs($this->makeOwner())
            ->put('/payment-accounts/' . $account->id, [
                'method' => 'bank_transfer',
                'bank_name' => 'Bank BRI',
                'account_name' => 'Owner Kos',
                'account_number' => '0987654321',
                'is_active' => '1',
            ])
            ->assertRedirect('/payment-accounts');

        $this->assertDatabaseHas('payment_accounts', [
            'id' => $account->id,
            'bank_name' => 'Bank BRI',
            'account_number' => '0987654321',
        ]);
    }

    public function test_owner_can_update_qris_without_reuploading_photo(): void
    {
        $account = PaymentAccount::create([
            'method' => 'qris',
            'account_name' => 'Kos Management',
            'qr_barcode' => 'payment-accounts/qris.png',
            'is_active' => true,
        ]);

        $this->actingAs($this->makeOwner())
            ->put('/payment-accounts/' . $account->id, [
                'method' => 'qris',
                'account_name' => 'Kos Management Baru',
                'is_active' => '1',
            ])
            ->assertRedirect('/payment-accounts');

        $this->assertDatabaseHas('payment_accounts', [
            'id' => $account->id,
            'account_name' => 'Kos Management Baru',
            'qr_barcode' => 'payment-accounts/qris.png',
        ]);
    }

    public function test_owner_can_delete_account(): void
    {
        $account = PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_name' => 'Owner Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $this->actingAs($this->makeOwner())
            ->delete('/payment-accounts/' . $account->id)
            ->assertRedirect('/payment-accounts');

        $this->assertDatabaseMissing('payment_accounts', ['id' => $account->id]);
    }

    public function test_admin_cannot_access_payment_accounts(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/payment-accounts')
            ->assertForbidden();

        $this->actingAs($this->makeAdmin())
            ->get('/payment-accounts/create')
            ->assertForbidden();
    }

    public function test_tenant_cannot_access_payment_accounts(): void
    {
        $this->actingAs($this->makeTenantUser())
            ->get('/payment-accounts')
            ->assertForbidden();
    }

    public function test_payment_create_page_shows_owner_payment_accounts(): void
    {
        $linked = $this->makeLinkedTenantUser();
        $this->makeInvoice(['tenant' => $linked['tenant']]);

        PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank Mandiri',
            'account_name' => 'Owner Kos',
            'account_number' => '555000111',
            'is_active' => true,
        ]);

        PaymentAccount::create([
            'method' => 'qris',
            'account_name' => 'Kos Management',
            'qr_barcode' => 'payment-accounts/qris.png',
            'is_active' => true,
        ]);

        $this->actingAs($linked['user'])
            ->get('/payments/create')
            ->assertStatus(200)
            ->assertSee('Bank Mandiri')
            ->assertSee('555000111')
            ->assertSee('QRIS Kami')
            ->assertSee('Kos Management');
    }
}