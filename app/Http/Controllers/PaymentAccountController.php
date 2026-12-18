<?php

namespace App\Http\Controllers;

use App\Models\PaymentAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentAccountController extends Controller
{
    public function index()
    {
        $accounts = PaymentAccount::orderBy('method')->latest()->get();

        return view('payment-accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('payment-accounts.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        if ($request->hasFile('qr_barcode')) {
            $data['qr_barcode'] = $request->file('qr_barcode')->store('payment-accounts', 'public');
        }

        PaymentAccount::create($data);

        return redirect()->route('payment-accounts.index')->with('success', 'Nomor pembayaran berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $account = PaymentAccount::findOrFail($id);

        return view('payment-accounts.edit', compact('account'));
    }

    public function update(Request $request, string $id)
    {
        $account = PaymentAccount::findOrFail($id);

        $data = $this->validateData($request, isUpdate: true);

        if ($request->hasFile('qr_barcode')) {
            if ($account->qr_barcode) {
                Storage::disk('public')->delete($account->qr_barcode);
            }
            $data['qr_barcode'] = $request->file('qr_barcode')->store('payment-accounts', 'public');
        } elseif ($account->method === 'qris' && $request->boolean('remove_qr_barcode')) {
            if ($account->qr_barcode) {
                Storage::disk('public')->delete($account->qr_barcode);
            }
            $data['qr_barcode'] = null;
        }

        $account->update($data);

        return redirect()->route('payment-accounts.index')->with('success', 'Nomor pembayaran berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $account = PaymentAccount::findOrFail($id);

        if ($account->qr_barcode) {
            Storage::disk('public')->delete($account->qr_barcode);
        }

        $account->delete();

        return redirect()->route('payment-accounts.index')->with('success', 'Nomor pembayaran berhasil dihapus.');
    }

    private function validateData(Request $request, bool $isUpdate = false): array
    {
        $data = $request->validate([
            'method' => 'required|in:bank_transfer,qris',
            'bank_name' => 'nullable|string|max:100',
            'account_name' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:50',
            'qr_barcode' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        if ($data['method'] === 'bank_transfer') {
            $request->validate([
                'bank_name' => 'required|string|max:100',
                'account_name' => 'required|string|max:150',
                'account_number' => 'required|string|max:50',
            ]);
        } else {
            $data['bank_name'] = null;
            $data['account_number'] = null;

            if (!$isUpdate) {
                $request->validate([
                    'account_name' => 'required|string|max:150',
                    'qr_barcode' => 'required|file|mimes:jpg,jpeg,png,webp|max:2048',
                ]);
            } else {
                $request->validate(['account_name' => 'required|string|max:150']);
            }
        }

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}