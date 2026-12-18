<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAccount;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['tenant', 'invoice', 'account']);

        $isTenant = auth()->user()->role === 'tenant';

        if ($isTenant) {
            $query->where('tenant_id', optional(auth()->user()->ownTenantProfile())->id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('transaction_number', 'like', '%' . $request->search . '%')
                    ->orWhereHas('tenant', function ($t) use ($request) {
                        $t->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->latest()->paginate(10)->withQueryString();

        $outstanding = null;

        if ($isTenant) {
            $profile = auth()->user()->ownTenantProfile();
            $invoices = $profile
                ? Invoice::where('tenant_id', $profile->id)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->with('payments')
                    ->get()
                : collect();

            $outstanding = [
                'count' => $invoices->count(),
                'total' => $invoices->sum(fn ($invoice) => $invoice->remaining_amount),
            ];
        }

        return view('payments.index', compact('payments', 'outstanding'));
    }

    public function create(Request $request)
    {
        $query = Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->with(['tenant', 'rental' => fn ($q) => $q->with('room')]);

        if (auth()->user()->role === 'tenant') {
            $query->where('tenant_id', optional(auth()->user()->ownTenantProfile())->id);
        }

        $invoices = $query->latest()->get();

        $bankAccounts = PaymentAccount::where('method', 'bank_transfer')->where('is_active', true)->get();
        $qrisAccounts = PaymentAccount::where('method', 'qris')->where('is_active', true)->get();
        $accounts = PaymentAccount::where('is_active', true)->orderBy('method')->get();

        $selectedInvoiceId = $request->filled('invoice_id') ? (int) $request->invoice_id : null;

        return view('payments.create', compact('invoices', 'bankAccounts', 'qrisAccounts', 'accounts', 'selectedInvoiceId'));
    }

    public function store(Request $request)
    {
        $isTenant = auth()->user()->role === 'tenant';

        $rules = [
            'invoice_id' => 'required|exists:invoices,id',
            'payment_date' => $isTenant ? 'nullable|date' : 'required|date',
            'amount' => $isTenant ? 'nullable|numeric|min:0.01' : 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank_transfer,qris',
            'proof' => $isTenant
                ? 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:2048'
                : 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
            'notes' => 'nullable|string',
        ];

        if (!$isTenant) {
            $rules['unique_code'] = 'nullable|string|max:20|required_if:payment_method,bank_transfer';
            $rules['qr_barcode'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|required_if:payment_method,qris';
        }

        $request->validate($rules);

        $invoice = Invoice::with('tenant')->findOrFail($request->invoice_id);

        if ($isTenant) {
            $profile = auth()->user()->ownTenantProfile();
            if (!$profile || $invoice->tenant_id !== $profile->id) {
                abort(403, 'Anda hanya dapat membayar tagihan Anda sendiri.');
            }
        }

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

        $lastPayment = Payment::latest('id')->first();
        $nextNumber = $lastPayment ? (int) substr($lastPayment->transaction_number, -4) + 1 : 1;
        $transactionNumber = 'TRX-' . date('Ymd') . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        $data = $request->only(['invoice_id', 'payment_date', 'amount', 'payment_method', 'unique_code', 'notes']);
        $data['kos_id'] = $invoice->kos_id ?: optional($invoice->tenant)->kos_id;
        $data['tenant_id'] = $invoice->tenant_id;
        $data['transaction_number'] = $transactionNumber;
        $data['status'] = 'pending';
        $data['payment_account_id'] = $paymentAccountId;

        if ($isTenant) {
            $data['payment_date'] = now()->toDateString();
            $data['amount'] = $invoice->total_amount;
            $data['unique_code'] = null;
        }

        if ($request->hasFile('proof')) {
            $data['proof'] = $request->file('proof')->store('payments', 'public');
        }

        if ($request->hasFile('qr_barcode')) {
            $data['qr_barcode'] = $request->file('qr_barcode')->store('payments', 'public');
        }

        Payment::create($data);

        return redirect()->route('payments.index')->with('success', 'Pembayaran berhasil dicatat. Menunggu verifikasi.');
    }

    public function show(string $id)
    {
        $payment = Payment::with(['tenant', 'account', 'invoice' => fn ($q) => $q->with(['rental' => fn ($r) => $r->with('room'), 'payments'])])->findOrFail($id);

        if (auth()->user()->role === 'tenant') {
            abort_unless($payment->tenant_id === optional(auth()->user()->ownTenantProfile())->id, 403, 'Anda hanya dapat melihat pembayaran Anda sendiri.');
        }

        return view('payments.show', compact('payment'));
    }

    public function edit(string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat melengkapi data pembayaran.');

        $payment = Payment::with(['tenant', 'invoice', 'account'])->findOrFail($id);
        $accounts = PaymentAccount::where('is_active', true)->orderBy('method')->get();

        return view('payments.edit', compact('payment', 'accounts'));
    }

    public function update(Request $request, string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat melengkapi data pembayaran.');

        $payment = Payment::findOrFail($id);

        $request->validate([
            'payment_method' => 'required|in:cash,bank_transfer,qris',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'unique_code' => 'nullable|string|max:20|required_if:payment_method,bank_transfer',
            'qr_barcode' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|required_if:payment_method,qris',
            'notes' => 'nullable|string',
        ]);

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

        $data = $request->only(['payment_method', 'payment_date', 'amount', 'unique_code', 'notes']);
        $data['payment_account_id'] = $paymentAccountId;

        if ($request->hasFile('qr_barcode')) {
            if ($payment->qr_barcode) {
                \Storage::disk('public')->delete($payment->qr_barcode);
            }
            $data['qr_barcode'] = $request->file('qr_barcode')->store('payments', 'public');
        }

        $payment->update($data);

        return redirect()->route('payments.show', $payment->id)->with('success', 'Data pembayaran berhasil diperbarui.');
    }

    public function verify(Request $request, string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat memverifikasi pembayaran.');

        $payment = Payment::with('invoice')->findOrFail($id);

        $action = $request->route('action') ?? 'verify';

        if (!in_array($action, ['verify', 'reject'])) {
            abort(404);
        }

        if ($payment->status !== 'pending') {
            return redirect()->back()->with('error', 'Pembayaran ini sudah diverifikasi/ditolak.');
        }

        if ($action === 'reject') {
            $payment->update(['status' => 'rejected']);
            return redirect()->back()->with('error', 'Pembayaran ditolak.');
        }

        $payment->update(['status' => 'verified']);

        Income::create([
            'payment_id' => $payment->id,
            'category' => 'rent',
            'date' => $payment->payment_date,
            'amount' => $payment->amount,
            'description' => 'Pembayaran ' . $payment->invoice->invoice_number,
            'reference' => $payment->transaction_number,
        ]);

        $this->updateInvoiceStatus($payment->invoice_id);

        return redirect()->back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    private function updateInvoiceStatus(int $invoiceId): void
    {
        $invoice = Invoice::with('payments')->findOrFail($invoiceId);

        $paidAmount = $invoice->payments->where('status', 'verified')->sum('amount');

        if ($paidAmount >= $invoice->total_amount) {
            $invoice->update(['status' => 'paid']);
        } elseif ($paidAmount > 0) {
            $invoice->update(['status' => 'partial']);
        } else {
            $invoice->update(['status' => 'unpaid']);
        }
    }
}