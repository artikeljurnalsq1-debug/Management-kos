<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Kos;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Rental;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;

class RentalController extends Controller
{
    public function index(Request $request)
    {
        $query = Rental::with(['tenant.kos', 'room.kos']);

        if (auth()->user()->role === 'tenant') {
            $query->where('tenant_id', optional(auth()->user()->ownTenantProfile())->id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('tenant', function ($t) use ($request) {
                    $t->where('name', 'like', '%' . $request->search . '%');
                })->orWhereHas('room', function ($r) use ($request) {
                    $r->where('room_number', 'like', '%' . $request->search . '%');
                })->orWhereHas('room.kos', function ($k) use ($request) {
                    $k->where('name', 'like', '%' . $request->search . '%');
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter kos: berguna untuk owner (memilih kos aktif) dan programmer (data lintas kos).
        if ($request->filled('kos_id')) {
            $query->where('kos_id', $request->kos_id);
        }

        $rentals = $query->latest()->paginate(10)->withQueryString();

        $kosList = Kos::orderBy('name')->get(['id', 'name']);

        return view('rentals.index', compact('rentals', 'kosList'));
    }

    public function create()
    {
        if (auth()->user()->role === 'tenant') {
            $profile = auth()->user()->ownTenantProfile();

            if (!$profile) {
                return redirect()->route('tenants.create')->with('error', 'Lengkapi data penghuni Anda terlebih dahulu sebelum membuat sewa.');
            }

            $tenants = collect([$profile]);

            // Penyewa bebas memilih kos mana pun; kamar diambil dari seluruh kos
            // yang masih kosong, lalu difilter di layar sesuai pilihan kos.
            $availableRooms = Room::withoutGlobalScope('belongs_to_kos')
                ->where('status', 'available')
                ->with('kos:id,name')
                ->orderBy('kos_id')
                ->orderBy('room_number')
                ->get();

            $availableCounts = $availableRooms->groupBy('kos_id')->map->count();

            // Semua kos aktif ditampilkan agar penyewa selalu bisa memilih kos,
            // meski kamarnya sedang penuh (jumlah kamar tersedia tampil di label).
            $kosOptions = Kos::where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(function ($kos) use ($availableCounts) {
                    $kos->available_rooms_count = (int) $availableCounts->get($kos->id, 0);

                    return $kos;
                });

            // Pastikan kos yang sudah ditautkan ke penyewa tetap muncul (walau
            // nonaktif) supaya pilihannya tampil dan otomatis terpilih.
            $currentKosId = auth()->user()->kos_id;
            if ($currentKosId && !$kosOptions->contains('id', (int) $currentKosId)) {
                $current = Kos::find($currentKosId);
                if ($current) {
                    $current->available_rooms_count = (int) $availableCounts->get($current->id, 0);
                    $kosOptions->push($current);
                }
            }

            $kosOptions = $kosOptions->values();

            $selectedKosId = old('kos_id', auth()->user()->kos_id);

            $bankAccounts = PaymentAccount::where('method', 'bank_transfer')->where('is_active', true)->get();
            $qrisAccounts = PaymentAccount::where('method', 'qris')->where('is_active', true)->get();
            $accounts = PaymentAccount::where('is_active', true)->orderBy('method')->get();

            return view('rentals.create', compact('tenants', 'availableRooms', 'kosOptions', 'selectedKosId', 'bankAccounts', 'qrisAccounts', 'accounts'));
        }

        $tenants = Tenant::where('status', 'active')->with('kos:id,name')->get();
        $availableRooms = Room::where('status', 'available')->with('kos:id,name')->orderBy('room_number')->get();
        return view('rentals.create', compact('tenants', 'availableRooms'));
    }

    public function store(Request $request)
    {
        $isTenant = auth()->user()->role === 'tenant';

        $rules = [
            'tenant_id' => $isTenant ? 'nullable' : 'required|exists:tenants,id',
            'kos_id' => $isTenant ? 'required|exists:kos,id' : 'nullable|exists:kos,id',
            'room_id' => 'required|exists:rooms,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'rent_price' => $isTenant ? 'nullable|numeric|min:0' : 'required|numeric|min:0',
            'deposit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ];

        if ($isTenant && $request->filled('start_date') && $request->filled('end_date')) {
            $minEnd = \Carbon\Carbon::parse($request->start_date)->addMonth()->toDateString();
            $rules['end_date'] = 'required|date|after_or_equal:' . $minEnd;
        }

        if ($isTenant) {
            // Pembayaran awal wajib dilakukan bersamaan dengan pengajuan sewa.
            $rules['payment_method'] = 'required|in:cash,bank_transfer,qris';
            $rules['payment_account_id'] = 'nullable|exists:payment_accounts,id';
            $rules['proof'] = 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:2048';
        }

        $request->validate($rules);

        // Penyewa belum tentu punya kos_id, jadi kamar harus dicari tanpa global scope.
        $roomQuery = $isTenant ? Room::withoutGlobalScope('belongs_to_kos') : Room::query();
        $room = $roomQuery->findOrFail($request->room_id);

        if ($room->status !== 'available') {
            return redirect()->back()->withInput()->with('error', 'Kamar tidak tersedia untuk disewa.');
        }

        $kosId = $isTenant ? (int) $request->kos_id : (int) $room->kos_id;

        if ($kosId !== (int) $room->kos_id) {
            return redirect()->back()->withInput()->with('error', 'Kamar yang dipilih bukan kamar di kos tersebut. Silakan pilih ulang.');
        }

        $hasActiveRental = Rental::withoutGlobalScope('belongs_to_kos')
            ->where('room_id', $room->id)
            ->where('status', 'active')
            ->exists();

        if ($hasActiveRental) {
            return redirect()->back()->withInput()->with('error', 'Kamar sedang memiliki sewa aktif.');
        }

        if ($isTenant && (int) auth()->user()->kos_id !== $kosId) {
            // Penyewa menyewa di kos pilihan, dicatat di akun & profilnya.
            auth()->user()->update(['kos_id' => $kosId]);
        }

        $data = $request->only([
            'tenant_id', 'room_id', 'start_date', 'end_date',
            'rent_price', 'deposit', 'notes'
        ]);
        $data['kos_id'] = $kosId;

        if ($isTenant) {
            $profile = auth()->user()->ownTenantProfile();
            if (!$profile) {
                abort(403, 'Data penghuni belum lengkap.');
            }
            $data['tenant_id'] = $profile->id;
            $data['rent_price'] = $room->price;
            $data['deposit'] = 0;
            $data['notes'] = null;
        }

        $rental = Rental::create($data + ['status' => 'active']);

        // Tandai penghuni "berada di kos ini" supaya owner/admin/programmer
        // tahu penyewa tersebut menyewa di kos mana. Hanya bila belum ada
        // sewa aktif lain di kos berbeda.
        $tenantId = (int) $data['tenant_id'];
        $hasOtherActiveRental = Rental::withoutGlobalScope('belongs_to_kos')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->where('id', '!=', $rental->id)
            ->exists();

        if (!$hasOtherActiveRental) {
            Tenant::withoutGlobalScope('belongs_to_kos')->where('id', $tenantId)->update(['kos_id' => $kosId]);
        }

        $room->update(['status' => 'occupied']);
        optional($rental->fresh()->tenant)->update(['status' => 'active']);

        if ($isTenant) {
            // ===== Pembayaran awal: buat tagihan bulan pertama + catat pembayaran =====
            $paymentAccountId = null;

            if ($request->payment_method !== 'cash') {
                $hasActiveAccount = PaymentAccount::where('method', $request->payment_method)->where('is_active', true)->exists();

                if ($request->filled('payment_account_id')) {
                    $account = PaymentAccount::where('id', $request->payment_account_id)
                        ->where('method', $request->payment_method)
                        ->where('is_active', true)
                        ->first();

                    if (!$account) {
                        return redirect()->back()->withInput()->with('error', 'Tujuan pembayaran tidak valid. Silakan pilih ' . ($request->payment_method === 'bank_transfer' ? 'nomor rekening' : 'QRIS') . ' yang tersedia.');
                    }

                    $paymentAccountId = $account->id;
                } elseif ($hasActiveAccount) {
                    return redirect()->back()->withInput()->with('error', 'Silakan pilih ' . ($request->payment_method === 'bank_transfer' ? 'nomor rekening tujuan' : 'QRIS tujuan') . ' terlebih dahulu.');
                }
            }

            $start = \Carbon\Carbon::parse($data['start_date']);
            $firstAmount = $data['rent_price'];

            $lastInvoice = Invoice::latest('id')->first();
            $invoiceSeq = $lastInvoice ? (int) substr($lastInvoice->invoice_number, -4) + 1 : 1;
            $invoiceNumber = 'INV-' . date('Ymd') . '-' . str_pad($invoiceSeq, 4, '0', STR_PAD_LEFT);

            $invoice = Invoice::create([
                'kos_id' => $kosId,
                'rental_id' => $rental->id,
                'tenant_id' => $rental->tenant_id,
                'invoice_number' => $invoiceNumber,
                'billing_period' => 'Bulan ke-1 — ' . $start->format('F Y'),
                'issue_date' => $data['start_date'],
                'due_date' => $start->copy()->addMonth()->toDateString(),
                'amount' => $firstAmount,
                'late_fee' => 0,
                'total_amount' => $firstAmount,
                'status' => 'unpaid',
            ]);

            $lastPayment = Payment::latest('id')->first();
            $paymentSeq = $lastPayment ? (int) substr($lastPayment->transaction_number, -4) + 1 : 1;
            $transactionNumber = 'TRX-' . date('Ymd') . '-' . str_pad($paymentSeq, 4, '0', STR_PAD_LEFT);

            $proofPath = $request->file('proof')->store('payments', 'public');

            Payment::create([
                'kos_id' => $kosId,
                'invoice_id' => $invoice->id,
                'tenant_id' => $rental->tenant_id,
                'payment_account_id' => $paymentAccountId,
                'transaction_number' => $transactionNumber,
                'payment_date' => now()->toDateString(),
                'amount' => $invoice->total_amount,
                'payment_method' => $request->payment_method,
                'unique_code' => null,
                'proof' => $proofPath,
                'status' => 'pending',
                'notes' => 'Pembayaran awal sewa kamar ' . $room->room_number,
            ]);

            return redirect()->route('rentals.index')
                ->with('success', 'Sewa berhasil dibuat. Pembayaran awal Rp ' . number_format($invoice->total_amount, 0, ',', '.') . ' sudah dicatat dan menunggu verifikasi penerima.');
        }

        return redirect()->route('rentals.index')->with('success', 'Sewa berhasil dibuat. Kamar kini berstatus occupied.');
    }

    public function show(string $id)
    {
        $rental = Rental::with(['tenant.kos', 'room.kos', 'invoices' => fn ($q) => $q->latest()])->findOrFail($id);

        if (auth()->user()->role === 'tenant') {
            abort_unless($rental->tenant_id === optional(auth()->user()->ownTenantProfile())->id, 403, 'Anda hanya dapat melihat sewa Anda sendiri.');
        }

        return view('rentals.show', compact('rental'));
    }

    public function edit(string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengubah data.');
        $rental = Rental::with(['tenant', 'room'])->findOrFail($id);
        $tenants = Tenant::where('status', 'active')->with('kos:id,name')->get();
        $rooms = Room::with('kos:id,name')->orderBy('room_number')->get();
        return view('rentals.edit', compact('rental', 'tenants', 'rooms'));
    }

    public function update(Request $request, string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengubah data.');
        $rental = Rental::findOrFail($id);

        $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'room_id' => 'required|exists:rooms,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'rent_price' => 'required|numeric|min:0',
            'deposit' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $oldRoomId = $rental->room_id;
        $newRoomId = $request->room_id;
        $newKosId = (int) Room::withoutGlobalScope('belongs_to_kos')->whereKey($newRoomId)->value('kos_id');

        if ($oldRoomId !== $newRoomId && $rental->status === 'active') {
            $newRoom = Room::findOrFail($newRoomId);
            if ($newRoom->status !== 'available') {
                return redirect()->back()->withInput()->with('error', 'Kamar baru tidak tersedia.');
            }
            Room::find($oldRoomId)->update(['status' => 'available']);
            $newRoom->update(['status' => 'occupied']);
        }

        $oldStatus = $rental->status;
        $rental->update($request->only([
            'tenant_id', 'room_id', 'start_date', 'end_date',
            'rent_price', 'deposit', 'status', 'notes'
        ]) + ['kos_id' => $newKosId]);

        // Sinkronkan kos penghuni dengan kamar yang dipilih.
        $hasOtherActiveRental = Rental::withoutGlobalScope('belongs_to_kos')
            ->where('tenant_id', $request->tenant_id)
            ->where('status', 'active')
            ->where('id', '!=', $rental->id)
            ->exists();

        if (!$hasOtherActiveRental) {
            Tenant::withoutGlobalScope('belongs_to_kos')->where('id', $request->tenant_id)->update(['kos_id' => $newKosId]);
        }

        if ($oldStatus === 'active' && $request->status !== 'active') {
            $room = Room::find($rental->room_id);
            if ($room) {
                $room->update(['status' => 'available']);
            }
        }

        if ($request->status === 'cancelled' || $request->status === 'completed') {
            $rental->tenant->update(['status' => 'inactive']);
        }

        return redirect()->route('rentals.index')->with('success', 'Sewa berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat menghapus data.');
        $rental = Rental::findOrFail($id);

        if ($rental->status === 'active') {
            $room = Room::find($rental->room_id);
            if ($room) {
                $room->update(['status' => 'available']);
            }
        }

        $rental->delete();

        return redirect()->route('rentals.index')->with('success', 'Sewa berhasil dihapus.');
    }
}