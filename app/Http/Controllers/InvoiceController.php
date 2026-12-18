<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Rental;
use App\Models\Tenant;
use App\Support\KosContext;
use App\Support\MonthlyInvoiceGenerator;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request, MonthlyInvoiceGenerator $generator)
    {
        // Otomatisasi: pastikan tagihan bulan berjalan sudah tersedia bagi penyewa
        // (pengganti bila scheduler belum sempat berjalan).
        $kosId = KosContext::id();
        if ($kosId !== null && in_array(auth()->user()->role, ['owner', 'admin', 'tenant'], true)) {
            $generator->ensureCurrentMonth($kosId);
        }

        $query = Invoice::with(['tenant', 'rental']);

        if (auth()->user()->role === 'tenant') {
            $query->where('tenant_id', optional(auth()->user()->ownTenantProfile())->id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_number', 'like', '%' . $request->search . '%')
                    ->orWhereHas('tenant', function ($t) use ($request) {
                        $t->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $unpaidCount = (clone $query)->whereIn('status', ['unpaid', 'partial', 'overdue'])->count();

        $invoices = $query->latest()->paginate(10)->withQueryString();

        return view('invoices.index', compact('invoices', 'unpaidCount'));
    }

    public function create()
    {
        $tenants = Tenant::with(['rentals' => fn ($q) => $q->where('status', 'active')->with('room')])
            ->orderBy('name')
            ->get();

        // Saran kode unik tagihan - boleh diganti, kosongkan untuk pakai otomatis.
        $suggested = Invoice::generateUniqueNumber(now());

        return view('invoices.create', compact('tenants', 'suggested'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tenant_name' => 'required|string|max:255',
            'invoice_number' => 'nullable|string|max:50|unique:invoices,invoice_number',
            'billing_period' => 'nullable|string|max:100',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'amount' => 'required|numeric|min:0',
            'late_fee' => 'nullable|numeric|min:0',
        ]);

        $tenant = Tenant::where('name', $request->tenant_name)->first();

        if (!$tenant) {
            return redirect()->back()->withInput()->with('error', 'Nama penyewa tidak ditemukan. Pastikan penghuni sudah terdaftar di menu Penghuni.');
        }

        $rental = $tenant->rentals()->where('status', 'active')->latest('id')->first();

        if (!$rental) {
            return redirect()->back()->withInput()->with('error', 'Penyewa ini belum memiliki sewa aktif. Buat sewa terlebih dahulu.');
        }

        $lateFee = $request->late_fee ?? 0;

        $invoice = Invoice::create([
            'kos_id' => $tenant->kos_id ?: $rental->kos_id,
            'rental_id' => $rental->id,
            'tenant_id' => $tenant->id,
            'invoice_number' => $request->filled('invoice_number')
                ? $request->invoice_number
                : Invoice::generateUniqueNumber(now()),
            'billing_period' => $request->billing_period,
            'issue_date' => $request->issue_date,
            'due_date' => $request->due_date,
            'amount' => $request->amount,
            'late_fee' => $lateFee,
            'total_amount' => $request->amount + $lateFee,
            'status' => 'unpaid',
        ]);

        return redirect()->route('invoices.show', $invoice->id)->with('success', 'Tagihan berhasil dibuat.');
    }

    public function show(string $id)
    {
        $invoice = Invoice::with(['tenant', 'rental' => fn ($q) => $q->with('room'), 'payments' => fn ($q) => $q->latest()])->findOrFail($id);

        if (auth()->user()->role === 'tenant') {
            abort_unless($invoice->tenant_id === optional(auth()->user()->ownTenantProfile())->id, 403, 'Anda hanya dapat melihat tagihan Anda sendiri.');
        }

        return view('invoices.show', compact('invoice'));
    }

    public function updateStatus(Request $request, string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengubah status tagihan.');

        $request->validate([
            'status' => 'required|in:unpaid,partial,paid,overdue,cancelled',
        ]);

        $invoice = Invoice::findOrFail($id);

        if ($invoice->status === 'paid' && $request->status !== 'paid') {
            if ($invoice->paid_amount > 0) {
                return redirect()->back()->with('error', 'Tagihan yang sudah lunas tidak dapat diubah menjadi unpaid.');
            }
        }

        $invoice->update(['status' => $request->status]);

        return redirect()->back()->with('success', 'Status tagihan berhasil diperbarui.');
    }
}