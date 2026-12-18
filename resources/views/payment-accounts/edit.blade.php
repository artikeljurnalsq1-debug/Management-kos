<x-app-layout pageTitle="Edit Nomor Pembayaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Edit Nomor Pembayaran</h4>
        <a href="{{ route('payment-accounts.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('payment-accounts.update', $account->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="method" class="form-label">Metode <span class="text-danger">*</span></label>
                        <select name="method" id="method" class="form-select @error('method') is-invalid @enderror" required>
                            <option value="bank_transfer" @selected(old('method', $account->method) === 'bank_transfer')>Transfer Bank</option>
                            <option value="qris" @selected(old('method', $account->method) === 'qris')>QRIS</option>
                        </select>
                        @error('method')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 d-none" id="bank-name-wrap">
                        <label for="bank_name" class="form-label">Nama Bank <span class="text-danger">*</span></label>
                        <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $account->bank_name) }}" placeholder="Contoh: BCA, BRI, Mandiri" class="form-control @error('bank_name') is-invalid @enderror">
                        @error('bank_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="account_name" class="form-label">Atas Nama <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" id="account_name" value="{{ old('account_name', $account->account_name) }}" placeholder="Nama pemilik rekening / merchant QRIS" class="form-control @error('account_name') is-invalid @enderror">
                        @error('account_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 d-none" id="account-number-wrap">
                        <label for="account_number" class="form-label">Nomor Rekening <span class="text-danger">*</span></label>
                        <input type="text" name="account_number" id="account_number" value="{{ old('account_number', $account->account_number) }}" placeholder="Nomor rekening milik owner" class="form-control @error('account_number') is-invalid @enderror">
                        @error('account_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 d-none" id="qr-barcode-wrap">
                        <label for="qr_barcode" class="form-label">Foto QRIS</label>
                        <input type="file" name="qr_barcode" id="qr_barcode" accept="image/jpg,image/jpeg,image/png,image/webp" class="form-control @error('qr_barcode') is-invalid @enderror">
                        @if($account->qr_barcode)
                            <div class="mt-2 d-flex align-items-center gap-3">
                                <img src="{{ asset('storage/' . $account->qr_barcode) }}" alt="QRIS" class="rounded border" style="max-width: 150px; max-height: 150px;">
                                <div class="form-check">
                                    <input type="checkbox" name="remove_qr_barcode" id="remove_qr_barcode" value="1" class="form-check-input">
                                    <label for="remove_qr_barcode" class="form-check-label small text-danger">Hapus foto QRIS</label>
                                </div>
                            </div>
                        @endif
                        @error('qr_barcode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Keterangan</label>
                        <input type="text" name="description" id="description" value="{{ old('description', $account->description) }}" placeholder="Contoh: Transfer antar bank ke rekening BCA" class="form-control @error('description') is-invalid @enderror">
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input" @checked(old('is_active', $account->is_active))>
                            <label for="is_active" class="form-check-label">Aktif (tampil untuk penyewa)</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('payment-accounts.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const methodSelect = document.getElementById('method');
        const bankWrap = document.getElementById('bank-name-wrap');
        const numWrap = document.getElementById('account-number-wrap');
        const qrWrap = document.getElementById('qr-barcode-wrap');

        function toggleMethodFields() {
            const method = methodSelect.value;
            bankWrap.classList.toggle('d-none', method !== 'bank_transfer');
            numWrap.classList.toggle('d-none', method !== 'bank_transfer');
            qrWrap.classList.toggle('d-none', method !== 'qris');
        }

        methodSelect.addEventListener('change', toggleMethodFields);
        toggleMethodFields();
    </script>
</x-app-layout>