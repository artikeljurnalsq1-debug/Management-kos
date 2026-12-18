<x-app-layout pageTitle="Tambah Pengeluaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Tambah Pengeluaran</h4>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="category" class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required>
                                <option value="">Pilih Kategori</option>
                                <option value="electricity" {{ old('category') === 'electricity' ? 'selected' : '' }}>Listrik</option>
                                <option value="water" {{ old('category') === 'water' ? 'selected' : '' }}>Air</option>
                                <option value="internet" {{ old('category') === 'internet' ? 'selected' : '' }}>Internet</option>
                                <option value="cleaning" {{ old('category') === 'cleaning' ? 'selected' : '' }}>Kebersihan</option>
                                <option value="maintenance" {{ old('category') === 'maintenance' ? 'selected' : '' }}>Perawatan</option>
                                <option value="salary" {{ old('category') === 'salary' ? 'selected' : '' }}>Gaji</option>
                                <option value="security" {{ old('category') === 'security' ? 'selected' : '' }}>Keamanan</option>
                                <option value="tax" {{ old('category') === 'tax' ? 'selected' : '' }}>Pajak</option>
                                <option value="equipment" {{ old('category') === 'equipment' ? 'selected' : '' }}>Peralatan</option>
                                <option value="other" {{ old('category') === 'other' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="date" id="date" value="{{ old('date', date('Y-m-d')) }}" class="form-control @error('date') is-invalid @enderror" required>
                            @error('date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="amount" class="form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" data-currency name="amount" id="amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" placeholder="0" required>
                            @error('amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="vendor" class="form-label">Vendor</label>
                            <input type="text" name="vendor" id="vendor" value="{{ old('vendor') }}" class="form-control @error('vendor') is-invalid @enderror">
                            @error('vendor')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <input type="text" name="description" id="description" value="{{ old('description') }}" class="form-control @error('description') is-invalid @enderror">
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="receipt" class="form-label">Bukti/ Kwitansi</label>
                            <input type="file" name="receipt" id="receipt" class="form-control @error('receipt') is-invalid @enderror" accept="image/*,.pdf">
                            @error('receipt')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="notes" class="form-label">Catatan</label>
                            <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('expenses.index') }}">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
