<x-app-layout pageTitle="Buat Akun Admin/Penyewa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Buat Akun Admin / Penyewa</h4>
            <p class="text-muted small mb-0">Akun dibuat langsung aktif dan hanya terhubung ke kos milik Anda.</p>
        </div>
        <a href="{{ route('owner-accounts.index') }}" class="btn btn-outline-secondary">&larr; Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            @if(($kosList ?? collect())->isEmpty())
                <div class="alert alert-warning mb-0">
                    Anda belum memiliki kos. Buat kos terlebih dahulu di menu <a href="{{ route('kos.index') }}">Kelola Kos</a> sebelum membuat akun admin/penyewa.
                </div>
            @else
            <form action="{{ route('owner-accounts.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="">Pilih Role</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="tenant" {{ old('role') === 'tenant' ? 'selected' : '' }}>Penyewa</option>
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="kos_id" class="form-label">Kos Terkait <span class="text-danger">*</span></label>
                        <select name="kos_id" id="kos_id" class="form-select @error('kos_id') is-invalid @enderror" required>
                            <option value="">Pilih Kos</option>
                            @foreach($kosList as $kos)
                                <option value="{{ $kos->id }}" {{ (int) old('kos_id') === (int) $kos->id ? 'selected' : '' }}>{{ $kos->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Akun hanya akan terhubung ke kos milik Anda yang dipilih.</div>
                        @error('kos_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('owner-accounts.index') }}">Batal</a>
                </div>
            </form>
            @endif
        </div>
    </div>
</x-app-layout>
