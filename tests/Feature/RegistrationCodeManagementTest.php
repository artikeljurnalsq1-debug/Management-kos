<?php

namespace Tests\Feature;

use App\Mail\RegistrationCodeMail;
use App\Models\RegistrationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationCodeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_generate_code_and_it_sends_email_when_target_given(): void
    {
        Mail::fake();

        $owner = $this->makeOwner();

        $this->actingAs($owner)
            ->post('/registration-codes', [
                'role' => 'tenant',
                'target_email' => 'calon@kos.test',
                'expire_days' => 7,
            ])
            ->assertRedirect('/users');

        $code = RegistrationCode::first();
        $this->assertNotNull($code);
        $this->assertSame('tenant', $code->role);
        $this->assertSame('calon@kos.test', $code->target_email);
        $this->assertFalse($code->isUsed());

        Mail::assertSent(RegistrationCodeMail::class, fn ($mail) => $mail->hasTo('calon@kos.test'));
    }

    public function test_owner_can_resend_code_to_email(): void
    {
        Mail::fake();

        $owner = $this->makeOwner();
        $code = RegistrationCode::create([
            'code' => 'RESENDAJA',
            'role' => 'admin',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->post('/registration-codes/' . $code->id . '/send', [
                'target_email' => 'admincalon@kos.test',
            ])
            ->assertRedirect('/users');

        $this->assertDatabaseHas('registration_codes', [
            'id' => $code->id,
            'target_email' => 'admincalon@kos.test',
        ]);

        Mail::assertSent(RegistrationCodeMail::class, fn ($mail) => $mail->hasTo('admincalon@kos.test'));
    }

    public function test_owner_can_delete_code(): void
    {
        $owner = $this->makeOwner();
        $code = RegistrationCode::create([
            'code' => 'HAPUSDONG',
            'role' => 'tenant',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->delete('/registration-codes/' . $code->id)
            ->assertRedirect('/users');

        $this->assertDatabaseMissing('registration_codes', ['id' => $code->id]);
    }

    public function test_admin_cannot_manage_registration_codes(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/registration-codes', ['role' => 'tenant'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete('/registration-codes/1')
            ->assertForbidden();
    }

    public function test_tenant_cannot_manage_registration_codes(): void
    {
        $tenant = $this->makeTenantUser();

        $this->actingAs($tenant)
            ->post('/registration-codes', ['role' => 'tenant'])
            ->assertForbidden();
    }

    public function test_users_page_shows_registration_code_list(): void
    {
        $owner = $this->makeOwner();
        RegistrationCode::create([
            'code' => 'LISTCODE1',
            'role' => 'owner',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get('/users')
            ->assertStatus(200)
            ->assertSee('Kode Unik Registrasi')
            ->assertSee('LISTCODE1');
    }
}