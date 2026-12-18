<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalPrepayment;
use App\Support\MonthlyInvoiceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pembayaran sewa di muka (beberapa bulan sekaligus).
 *
 * Owner/admin mencatat di muka, atau penyewa sendiri yang membayar. Efeknya:
 *  - rentals.paid_through diperpanjang sampai bulan terakhir yang dibayar;
 *  - tagihan sewa bulanan untuk periode tersebut TIDAK dikeluarkan lagi
 *    (MonthlyInvoiceGenerator melewatinya otomatis);
 *  - tagihan yang sudah terbit dalam periode tersebut ditandai lunas dan
 *    dicatat pembayarannya (kredit sewa).
 */
class PrepaymentController extends Controller
{
    public function create()
    {
        $user = auth()->user();

        if ($user->role === 'tenant') {
            $profile = $user->ownTenantProfile();

            if (!$profile) {
                return redirect()->route('invoices.index')
                    ->with('error', 'Lengkapi data penghuni Anda terlebih dahulu sebelum membayar sewa di muka.');
            }

            $rentals = Rental::withoutGlobalScopes()
                ->with(['tenant', 'room', 'room.kos:id,name'])
                ->where('tenant_id', $profile->id)
                ->where('status', 'active')
                ->orderByDesc('start_date')
                ->get();

            $history = RentalPrepayment::withoutGlobalScopes()
                ->with(['rental.room', 'recorder'])
                ->whereIn('rental_id', $rentals->pluck('id'))
                ->latest()
                ->limit(20)
                ->get();
        } else {
            $rentals = Rental::with(['tenant', 'room', 'room.kos:id,name'])
                ->where('status', 'active')
                ->orderByDesc('start_date')
                ->get();

            $history = RentalPrepayment::with(['rental.tenant', 'rental.room', 'recorder'])
                ->latest()
                ->limit(20)
                ->get();
        }

        return view('prepayments.create', compact('rentals', 'history'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['owner', 'admin', 'tenant']), 403);

        $validated = $request->validate([
            'rental_id' => 'required|integer',
            'months' => ['required', 'integer', 'between:1,12'],
            'note' => 'nullable|string|max:500',
        ]);

        if ($user->role === 'tenant') {
            $rental = Rental::withoutGlobalScopes()
                ->with('tenant')
                ->where('tenant_id', optional($user->ownTenantProfile())->id)
                ->find($validated['rental_id']);
        } else {
            $rental = Rental::with('tenant')->find($validated['rental_id']);
        }

        abort_unless($rental, 422, 'Sewa tidak ditemukan.');
        abort_unless($rental->status === 'active', 422, 'Sewa sudah tidak aktif.');

        $months = (int) $validated['months'];

        // Cakupan dimulai dari bulan berjalan (berdasarkan tanggal sistem aktif).
        $from = now()->copy()->startOfMonth();
        $through = $from->copy()->addMonths($months - 1);
        $fromKey = $from->format('Y-m');
        $throughKey = $through->format('Y-m');

        $amount = (float) $rental->rent_price * $months;

        $prepayment = DB::transaction(function () use ($rental, $months, $amount, $from, $fromKey, $throughKey, $validated) {
            $prepayment = RentalPrepayment::create([
                'rental_id' => $rental->id,
                'kos_id' => $rental->kos_id,
                'months' => $months,
                'amount' => $amount,
                'period_from' => $fromKey,
                'period_through' => $throughKey,
                'note' => $validated['note'] ?? null,
                'recorded_by' => auth()->id(),
            ]);

            // Perluas cakupan sewa terbayar.
            $newThrough = $rental->paid_through && $rental->paid_through > $throughKey
                ? $rental->paid_through
                : $throughKey;

            if ($rental->paid_through !== $newThrough) {
                $rental->update(['paid_through' => $newThrough]);
            }

            // Tagihan yang sudah terbit dalam periode tercakup -> lunas + catat pembayaran.
            $labels = [];
            for ($m = $from->copy(); $m->format('Y-m') <= $throughKey; $m->addMonth()) {
                $labels[] = MonthlyInvoiceGenerator::periodLabel($m);
            }

            $invoices = Invoice::withoutGlobalScopes()
                ->where('rental_id', $rental->id)
                ->whereIn('billing_period', $labels)
                ->where('status', '!=', 'paid')
                ->get();

            foreach ($invoices as $invoice) {
                do {
                    $tx = sprintf('PMT-%s-%s', $invoice->issue_date->format('Ym'), random_int(100000, 999999));
                } while (Payment::where('transaction_number', $tx)->exists());

                Payment::create([
                    'kos_id' => $rental->kos_id,
                    'invoice_id' => $invoice->id,
                    'tenant_id' => $rental->tenant_id,
                    'transaction_number' => $tx,
                    'payment_date' => now()->toDateString(),
                    'amount' => (float) $invoice->total_amount,
                    'payment_method' => 'cash',
                    'status' => 'verified',
                    'notes' => 'Sewa di muka ' . $months . ' bulan (kredit sewa).',
                ]);

                $invoice->update(['status' => 'paid']);
            }

            return $prepayment;
        });

        return redirect()->route('invoices.index')
            ->with('success', sprintf(
                'Pembayaran sewa di muka %d bulan (Rp %s) tercatat: tagihan sampai %s sudah lunas / tidak diterbitkan.',
                $prepayment->months,
                number_format($prepayment->amount, 0, ',', '.'),
                MonthlyInvoiceGenerator::periodLabel($through)
            ));
    }
}