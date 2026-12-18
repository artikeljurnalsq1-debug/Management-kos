<x-app-layout pageTitle="Profil Saya">
    <div class="row g-4 justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="card-title fw-bold text-dark mb-1">Informasi Profil</h5>
                    <p class="text-muted small mb-4">Perbarui informasi akun dan alamat email Anda.</p>
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            @if(auth()->user()->role === 'tenant')
                <div class="card shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="card-title fw-bold text-dark mb-1">Kos Saya</h5>
                        <p class="text-muted small mb-4">
                            Pilih kos tempat Anda menyewa. Data penghuni dan sewa Anda akan terhubung ke kos ini.
                        </p>

                        @if(session('status') === 'kos-updated')
                            <div class="alert alert-success py-2 small">Kos berhasil diperbarui.</div>
                        @endif

                        <form method="POST" action="{{ route('profile.kos.update') }}" class="row g-3 align-items-end">
                            @csrf
                            @method('PUT')
                            <div class="col-md-8">
                                <label for="kos_id" class="form-label">Kos yang disewa</label>
                                <select id="kos_id" name="kos_id" class="form-select @error('kos_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih kos --</option>
                                    @foreach($kosList as $kos)
                                        <option value="{{ $kos->id }}" @selected((int) old('kos_id', auth()->user()->kos_id) === (int) $kos->id)>
                                            {{ $kos->name }}@if($kos->owner) &mdash; pemilik: {{ $kos->owner->name }}@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('kos_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if(!auth()->user()->kos_id)
                                    <div class="form-text text-danger">Anda belum memilih kos. Pilih satu agar data Anda tampil.</div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">Simpan Kos</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="card-title fw-bold text-dark mb-1">Perbarui Password</h5>
                    <p class="text-muted small mb-4">Pastikan akun Anda menggunakan password yang kuat.</p>
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card shadow-sm border-danger-subtle">
                <div class="card-body p-4">
                    <h5 class="card-title fw-bold text-danger mb-1">Hapus Akun</h5>
                    <p class="text-muted small mb-4">Setelah akun dihapus, seluruh data akan dihapus permanen.</p>
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>