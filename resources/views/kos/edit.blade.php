<x-app-layout pageTitle="Edit Kos">
    @php $isActive = (int) $kos->id === (int) \App\Support\KosContext::id(); @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Edit Kos</h4>
        <a href="{{ route('kos.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('kos.update', $kos->id) }}" method="POST">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nama Kos <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $kos->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Telepon</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $kos->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label">Alamat</label>
                        <input type="text" name="address" id="address" value="{{ old('address', $kos->address) }}" class="form-control @error('address') is-invalid @enderror">
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Keterangan</label>
                        <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $kos->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input" @checked(old('is_active', $kos->is_active))>
                            <label for="is_active" class="form-check-label">Kos aktif</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('kos.index') }}" class="btn btn-outline-secondary">Batal</a>
                    @if(!$isActive)
                        <form action="{{ route('kos.destroy', $kos->id) }}" method="POST" class="ms-auto" onsubmit="return confirm('Hapus kos ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">Hapus Kos</button>
                        </form>
                    @endif
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
