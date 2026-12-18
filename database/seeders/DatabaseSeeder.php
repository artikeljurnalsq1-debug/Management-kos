<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\RegistrationCode;
use App\Models\Room;
use App\Models\Room as RoomModel;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Users — updateOrCreate agar email/nama/password SELALU diset dari seeder saat db:seed dijalankan ulang
        User::updateOrCreate(['email' => 'owner@kos.test'], [
            'name' => 'Owner Kos',
            'password' => bcrypt('owner1122'),
            'role' => 'owner',
        ]);

        User::updateOrCreate(['email' => 'admin@kos.test'], [
            'name' => 'Admin Kos',
            'password' => bcrypt('owner2211'),
            'role' => 'admin',
        ]);

        User::updateOrCreate(['email' => 'tenant@kos.test'], [
            'name' => 'Penghuni Kos',
            'password' => bcrypt('penyewa12'),
            'role' => 'tenant',
        ]);

        User::updateOrCreate(['email' => 'admin2@kos.test'], [
            'name' => 'Admin Operasional',
            'password' => bcrypt('9b7cze3qar'),
            'role' => 'admin',
        ]);

        User::updateOrCreate(['email' => 'user.sewa@kos.test'], [
            'name' => 'Pengguna Sewa',
            'password' => bcrypt('3xm4cebd9g'),
            'role' => 'tenant',
        ]);

        // Kode unik registrasi uji (pendaftaran publik, otomatis dikirim via email saat dibuat)
        $ownerRecord = User::where('email', 'owner@kos.test')->first();
        foreach ([
            ['code' => 'OWNER-0001', 'role' => 'owner'],
            ['code' => 'ADMIN-0001', 'role' => 'admin'],
            ['code' => 'TENANT-0001', 'role' => 'tenant'],
        ] as $rc) {
            RegistrationCode::updateOrCreate(['code' => $rc['code']], [
                'role' => $rc['role'],
                'expires_at' => now()->addDays(7),
                'created_by' => $ownerRecord?->id,
            ]);
        }

        // Bersihkan data demo lama agar db:seed bisa dijalankan ulang tanpa duplikat
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Income::truncate();
        Payment::truncate();
        Invoice::truncate();
        \App\Models\Rental::truncate();
        Expense::truncate();
        PaymentAccount::truncate();
        Room::truncate();
        Tenant::truncate();
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Rooms
        $rooms = [];
        foreach (range(1, 12) as $i) {
            $floor = ceil($i / 4);
            $rooms[] = RoomModel::create([
                'room_number' => sprintf('%d%02d', $floor, $i),
                'floor' => 'Lantai ' . $floor,
                'room_type' => $i <= 4 ? 'Standard' : ($i <= 8 ? 'Deluxe' : 'Premium'),
                'price' => $i <= 4 ? 800000 : ($i <= 8 ? 1200000 : 1500000),
                'status' => 'available',
            ]);
        }

        // Nomor pembayaran milik owner (ditampilkan ke penyewa saat memilih metode pembayaran)
        $bankAccount = PaymentAccount::create([
            'method' => 'bank_transfer',
            'bank_name' => 'Bank BCA',
            'account_name' => 'Owner Kos',
            'account_number' => '1234567890',
            'description' => 'Transfer antar bank ke rekening BCA a.n. Owner Kos',
            'is_active' => true,
        ]);

        $qrisAccount = PaymentAccount::create([
            'method' => 'qris',
            'account_name' => 'Kos Management',
            'description' => 'Pindai QRIS Kos Management',
            'is_active' => true,
        ]);

        // Tenants
        $tenantData = [
            ['name' => 'Budi Santoso', 'birth_date' => '1998-03-15', 'phone' => '081234567890', 'email' => 'budi@email.com', 'gender' => 'male'],
            ['name' => 'Siti Rahayu', 'birth_date' => '2000-07-22', 'phone' => '081234567891', 'email' => 'siti@email.com', 'gender' => 'female'],
            ['name' => 'Andi Wijaya', 'birth_date' => '1996-11-05', 'phone' => '081234567892', 'email' => 'andi@email.com', 'gender' => 'male'],
            ['name' => 'Rina Susanti', 'birth_date' => '1999-01-30', 'phone' => '081234567893', 'email' => 'rina@email.com', 'gender' => 'female'],
            ['name' => 'Dedi Kurniawan', 'birth_date' => '1997-09-12', 'phone' => '081234567894', 'email' => 'dedi@email.com', 'gender' => 'male'],
        ];

        $tenants = [];
        foreach ($tenantData as $i => $td) {
            $tenants[] = Tenant::create(array_merge($td, [
                'status' => 'active',
                'identity_number' => '3201' . str_pad($i + 1, 12, '0', STR_PAD_LEFT),
            ]));
        }

        // Rentals (4 active)
        $activeRooms = array_slice($rooms, 0, 5);
        foreach ($activeRooms as $i => $room) {
            if (!isset($tenants[$i])) break;

            $rental = \App\Models\Rental::create([
                'tenant_id' => $tenants[$i]->id,
                'room_id' => $room->id,
                'start_date' => Carbon::now()->subMonths(3)->startOfMonth()->addDays($i * 2),
                'end_date' => Carbon::now()->addMonths(9),
                'rent_price' => $room->price,
                'deposit' => $room->price,
                'status' => 'active',
            ]);

            $room->update(['status' => 'occupied']);

            // Create invoice for each active rental (kode unik diisi manual, unik)
            $invoice = Invoice::create([
                'rental_id' => $rental->id,
                'tenant_id' => $tenants[$i]->id,
                'invoice_number' => 'KODETAGIH-' . ($i + 1),
                'billing_period' => Carbon::now()->format('F Y'),
                'issue_date' => Carbon::now()->startOfMonth(),
                'due_date' => Carbon::now()->startOfMonth()->addDays(10),
                'amount' => $room->price,
                'late_fee' => 0,
                'total_amount' => $room->price,
                'status' => 'unpaid',
            ]);

            // Create income for verified payments
            if ($i < 3) {
                $methods = ['cash', 'bank_transfer', 'qris'];
                $accountIds = [null, $bankAccount->id, $qrisAccount->id];
                $payment = Payment::create([
                    'invoice_id' => $invoice->id,
                    'tenant_id' => $tenants[$i]->id,
                    'transaction_number' => 'TRX-' . Carbon::now()->format('Ymd') . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'payment_date' => Carbon::now()->subDays(5 + $i),
                    'amount' => $room->price,
                    'payment_method' => $methods[$i % 3],
                    'payment_account_id' => $accountIds[$i % 3],
                    'unique_code' => $i % 3 === 1 ? strval(rand(100, 999)) : null,
                    'status' => 'verified',
                ]);

                $invoice->update(['status' => 'paid']);

                Income::create([
                    'payment_id' => $payment->id,
                    'category' => 'rent',
                    'date' => $payment->payment_date,
                    'amount' => $payment->amount,
                    'description' => 'Pembayaran sewa ' . $invoice->billing_period,
                    'reference' => $payment->transaction_number,
                ]);
            }
        }

        // Link akun role tenant ke data penghuni (untuk akses data sendiri)
        $tenantUser = User::where('email', 'tenant@kos.test')->first();
        $tenantUserSewa = User::where('email', 'user.sewa@kos.test')->first();
        if ($tenantUser && isset($tenants[3])) {
            $tenants[3]->update(['user_id' => $tenantUser->id]);
        }
        if ($tenantUserSewa && isset($tenants[4])) {
            $tenants[4]->update(['user_id' => $tenantUserSewa->id]);
        }

        // Sample expenses
        $expenseCategories = ['electricity', 'water', 'internet', 'cleaning', 'maintenance'];
        $vendors = ['PLN', 'PDAM', 'IndiHome', 'Bersih Bersih', 'Tukang Teknisi'];
        foreach ($expenseCategories as $i => $cat) {
            Expense::create([
                'category' => $cat,
                'date' => Carbon::now()->subDays(10 + $i * 3),
                'amount' => [500000, 200000, 350000, 150000, 250000][$i],
                'description' => 'Biaya ' . $vendors[$i] . ' bulan ' . Carbon::now()->format('F'),
                'vendor' => $vendors[$i],
            ]);
        }

        // One more income
        Income::create([
            'category' => 'other',
            'date' => Carbon::now()->subDays(3),
            'amount' => 500000,
            'description' => 'Pendapatan laundry',
            'reference' => 'LAUNDRY-001',
        ]);
    }
}