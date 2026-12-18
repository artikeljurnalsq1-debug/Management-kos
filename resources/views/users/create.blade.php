<x-app-layout pageTitle="Tambah Pengguna">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Tambah Pengguna</h4>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
                                <option value="">Pilih Role</option>
                                @if(in_array(auth()->user()->role, ['owner', 'programmer']))
                                    <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner</option>
                                @endif
                                <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="tenant" {{ old('role') === 'tenant' ? 'selected' : '' }}>Penyewa</option>
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6" id="kos-wrap">
                        <div class="mb-3">
                            <label for="kos_id" class="form-label">Kos Terkait <span class="text-danger">*</span></label>
                            <select name="kos_id" id="kos_id" class="form-select @error('kos_id') is-invalid @enderror">
                                <option value="">Pilih Kos</option>
                                @foreach($kosList ?? [] as $kos)
                                    <option value="{{ $kos->id }}" {{ (int) old('kos_id') === (int) $kos->id ? 'selected' : '' }}>{{ $kos->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Admin/Penyewa hanya dapat mengakses atau terhubung ke kos yang dipilih (sesuai kos yang Anda kelola).</div>
                            @error('kos_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const roleSelect = document.getElementById('role');
            const kosWrap = document.getElementById('kos-wrap');
            const kosSelect = document.getElementById('kos_id');

            function toggleKos() {
                const needKos = roleSelect.value === 'admin' || roleSelect.value === 'tenant';
                if (kosWrap) kosWrap.classList.toggle('d-none', !needKos);
                if (kosSelect) kosSelect.required = needKos;
            }

            roleSelect.addEventListener('change', toggleKos);
            toggleKos();
        })();
    </script>
</x-app-layout>
