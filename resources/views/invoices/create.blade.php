<x-app-layout pageTitle="Tambah Invoice">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Tambah Invoice</h4>
        <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('invoices.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="tenant_name" class="form-label">Nama Penyewa <span class="text-danger">*</span></label>
                        <input type="text" name="tenant_name" id="tenant_name" list="tenant-suggestions" value="{{ old('tenant_name') }}" placeholder="Ketik nama penyewa..." class="form-control @error('tenant_name') is-invalid @enderror" required>
                        <datalist id="tenant-suggestions">
                            @foreach($tenants as $tenant)
                                @if($tenant->rentals->where('status', 'active')->isNotEmpty())
                                    <option value="{{ $tenant->name }}">{{ $tenant->name }} ({{ $tenant->rentals->firstWhere('status', 'active')->room->room_number ?? '-' }})</option>
                                @endif
                            @endforeach
                        </datalist>
                        <div class="form-text">Diisi sendiri. Pastikan nama sesuai dengan data di menu Penghuni.</div>
                        @error('tenant_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="invoice_number" class="form-label">Kode Unik Tagihan</label>
                        <input type="text" name="invoice_number" id="invoice_number" value="{{ old('invoice_number', $suggested) }}" placeholder="INV-202610-123456" class="form-control @error('invoice_number') is-invalid @enderror">
                        <div class="form-text">Kode unik tiap tagihan selalu berbeda. Saran sistem sudah terisi - ganti bila perlu, atau biarkan untuk memakai kode otomatis (INV-TAHUNBULAN-6 digit).</div>
                        @error('invoice_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="billing_period" class="form-label">Periode Penagihan <span class="text-danger">*</span></label>
                        <input type="text" name="billing_period" id="billing_period" value="{{ old('billing_period') }}" placeholder="Contoh: Januari 2026" class="form-control @error('billing_period') is-invalid @enderror" required>
                        @error('billing_period')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="issue_date" class="form-label">Tanggal Terbit <span class="text-danger">*</span></label>
                        <input type="date" name="issue_date" id="issue_date" value="{{ old('issue_date', date('Y-m-d')) }}" class="form-control @error('issue_date') is-invalid @enderror" required>
                        @error('issue_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="due_date" class="form-label">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" id="due_date" value="{{ old('due_date') }}" class="form-control @error('due_date') is-invalid @enderror" required>
                        @error('due_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="amount" class="form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" data-currency name="amount" id="amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" placeholder="0" required>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="late_fee" class="form-label">Denda Keterlambatan (Rp)</label>
                        <input type="text" inputmode="numeric" data-currency name="late_fee" id="late_fee" value="{{ old('late_fee', 0) }}" class="form-control @error('late_fee') is-invalid @enderror" placeholder="0">
                        @error('late_fee')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
