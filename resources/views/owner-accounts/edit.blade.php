<x-app-layout pageTitle="Edit Akun Admin/Penyewa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Edit Akun</h4>
            <p class="text-muted small mb-0">Perbarui akun admin/penyewa yang terhubung ke kos Anda.</p>
        </div>
        <a href="{{ route('owner-accounts.index') }}" class="btn btn-outline-secondary">&larr; Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('owner-accounts.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password Baru</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Kosongkan jika tidak diubah">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="tenant" {{ old('role', $user->role) === 'tenant' ? 'selected' : '' }}>Penyewa</option>
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="kos_id" class="form-label">Kos Terkait <span class="text-danger">*</span></label>
                        <select name="kos_id" id="kos_id" class="form-select @error('kos_id') is-invalid @enderror" required>
                            <option value="">Pilih Kos</option>
                            @foreach($kosList as $kos)
                                <option value="{{ $kos->id }}" {{ (int) old('kos_id', $user->kos_id) === (int) $kos->id ? 'selected' : '' }}>{{ $kos->name }}</option>
                            @endforeach
                        </select>
                        @error('kos_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('owner-accounts.index') }}">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
