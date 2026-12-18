<x-app-layout pageTitle="Edit Pembayaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Edit Pembayaran</h4>
        <a href="{{ route('payments.show', $payment->id) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('payments.update', $payment->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">No Transaksi</label>
                        <input type="text" class="form-control" value="{{ $payment->transaction_number }}" disabled>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Penghuni</label>
                        <input type="text" class="form-control" value="{{ $payment->tenant?->name }}" disabled>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Invoice</label>
                        <input type="text" class="form-control" value="{{ $payment->invoice?->invoice_number }}" disabled>
                    </div>

                    <div class="col-md-6">
                        <label for="payment_method" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                            <option value="cash" @selected(old('payment_method', $payment->payment_method) === 'cash')>Tunai</option>
                            <option value="bank_transfer" @selected(old('payment_method', $payment->payment_method) === 'bank_transfer')>Transfer Bank</option>
                            <option value="qris" @selected(old('payment_method', $payment->payment_method) === 'qris')>QRIS</option>
                        </select>
                        @error('payment_method')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 d-none" id="account-select-wrap">
                        <label for="payment_account_id" class="form-label">Tujuan Pembayaran <span class="text-danger">*</span></label>
                        <select name="payment_account_id" id="payment_account_id" class="form-select @error('payment_account_id') is-invalid @enderror">
                            @foreach($accounts as $acc)
                                <option
                                    value="{{ $acc->id }}"
                                    data-method="{{ $acc->method }}"
                                    @selected(old('payment_account_id', $payment->payment_account_id) == $acc->id)
                                >
                                    @if($acc->method === 'bank_transfer')
                                        {{ $acc->bank_name }} {{ $acc->account_number }} — {{ $acc->account_name }}
                                    @else
                                        QRIS — {{ $acc->account_name }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Pilih rekening tujuan transfer atau QRIS yang digunakan untuk pembayaran ini.</div>
                        @error('payment_account_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="payment_date" class="form-label">Tanggal Pembayaran <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" id="payment_date" value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d')) }}" class="form-control @error('payment_date') is-invalid @enderror" required>
                        @error('payment_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="amount" class="form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" data-currency name="amount" id="amount" value="{{ old('amount', $payment->amount) }}" class="form-control @error('amount') is-invalid @enderror" placeholder="0" required>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 d-none" id="unique-code-wrap">
                        <label for="unique_code" class="form-label">Kode Unik No. Rekening <span class="text-danger">*</span></label>
                        <input type="text" name="unique_code" id="unique_code" value="{{ old('unique_code', $payment->unique_code) }}" placeholder="Contoh: 1234567890" class="form-control @error('unique_code') is-invalid @enderror">
                        <div class="form-text">Tuliskan kode unik nomor rekening untuk pembayaran transfer bank.</div>
                        @error('unique_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 d-none" id="qr-barcode-wrap">
                        <label for="qr_barcode" class="form-label">Foto Barcode QRIS <span class="text-danger">*</span></label>
                        <input type="file" name="qr_barcode" id="qr_barcode" accept="image/jpg,image/jpeg,image/png,image/webp" class="form-control @error('qr_barcode') is-invalid @enderror">
                        <div class="form-text">Unggah foto barcode QRIS yang digunakan penyewa.</div>
                        @if($payment->qr_barcode)
                            <div class="mt-2">
                                <img src="{{ asset('storage/' . $payment->qr_barcode) }}" alt="QRIS Barcode" class="rounded border" style="max-width: 150px; max-height: 150px;">
                            </div>
                        @endif
                        @error('qr_barcode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Catatan</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $payment->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('payments.show', $payment->id) }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const methodSelect = document.getElementById('payment_method');
        const uniqueWrap = document.getElementById('unique-code-wrap');
        const qrWrap = document.getElementById('qr-barcode-wrap');
        const accountWrap = document.getElementById('account-select-wrap');
        const accountSelect = document.getElementById('payment_account_id');

        function toggleMethodFields() {
            const method = methodSelect.value;
            uniqueWrap.classList.toggle('d-none', method !== 'bank_transfer');
            qrWrap.classList.toggle('d-none', method !== 'qris');
            if (accountWrap) {
                const show = method !== 'cash';
                accountWrap.classList.toggle('d-none', !show);
                if (show) {
                    let firstValid = null;
                    Array.from(accountSelect.options).forEach(opt => {
                        if (!opt.value) return;
                        const match = opt.getAttribute('data-method') === method;
                        opt.hidden = !match;
                        opt.disabled = !match;
                        if (match && !firstValid) firstValid = opt.value;
                    });
                    const current = accountSelect.value;
                    const currentValid = accountSelect.querySelector('option[data-method="' + method + '"][value="' + current + '"]');
                    if (!currentValid && firstValid) accountSelect.value = firstValid;
                    else if (!currentValid) accountSelect.value = '';
                }
            }
        }

        methodSelect.addEventListener('change', toggleMethodFields);
        toggleMethodFields();
    </script>
</x-app-layout>