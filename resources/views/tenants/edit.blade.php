<x-app-layout :pageTitle="auth()->user()->role === 'tenant' ? 'Data Penyewa' : 'Edit Penghuni'">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">{{ auth()->user()->role === 'tenant' ? 'Data Penyewa Saya' : 'Edit Penghuni' }}</h4>
        <a href="{{ route('tenants.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('tenants.update', $tenant->id) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap *</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $tenant->name) }}" required class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="identity_number" class="form-label">No. Kartu Tanda Penduduk (KTP)</label>
                                    <input type="text" name="identity_number" id="identity_number" value="{{ old('identity_number', $tenant->identity_number) }}" placeholder="Nomor KTP penyewa" class="form-control @error('identity_number') is-invalid @enderror">
                                    @error('identity_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="birth_date" class="form-label">Tanggal Lahir</label>
                                    <input type="date" name="birth_date" id="birth_date" value="{{ old('birth_date', $tenant->birth_date?->format('Y-m-d')) }}" class="form-control @error('birth_date') is-invalid @enderror">
                                    @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="gender" class="form-label">Jenis Kelamin</label>
                                    <select name="gender" id="gender" class="form-select @error('gender') is-invalid @enderror">
                                        <option value="">Pilih</option>
                                        <option value="male" @selected($tenant->gender === 'male')>Laki-laki</option>
                                        <option value="female" @selected($tenant->gender === 'female')>Perempuan</option>
                                    </select>
                                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Telepon</label>
                                    <input type="text" name="phone" id="phone" value="{{ old('phone', $tenant->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" name="email" id="email" value="{{ old('email', $tenant->email) }}" class="form-control @error('email') is-invalid @enderror">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Alamat Asal</label>
                            <textarea name="address" id="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $tenant->address) }}</textarea>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="photo" class="form-label">Foto Penyewa</label>
                                    <input type="file" name="photo" id="photo" accept="image/jpg,image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror">
                                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="photo_identity" class="form-label">Foto Identitas Penyewa</label>
                                    <input type="file" name="photo_identity" id="photo_identity" accept="image/jpg,image/jpeg,image/png,image/webp" class="form-control @error('photo_identity') is-invalid @enderror">
                                    @error('photo_identity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="photo_ktp" class="form-label">Foto Kartu Tanda Penduduk (KTP)</label>
                                    <input type="file" name="photo_ktp" id="photo_ktp" accept="image/jpg,image/jpeg,image/png,image/webp" class="form-control @error('photo_ktp') is-invalid @enderror">
                                    @error('photo_ktp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        @if(auth()->user()->role !== 'tenant')
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select name="status" id="status" class="form-select">
                                            <option value="active" @selected($tenant->status === 'active')>Aktif</option>
                                            <option value="inactive" @selected($tenant->status === 'inactive')>Nonaktif</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="row g-2 mb-3">
                            @if($tenant->photo)
                                <div class="col-auto">
                                    <img src="{{ asset('storage/' . $tenant->photo) }}" alt="Foto Penyewa" class="img-thumbnail" style="max-width: 96px; max-height: 96px;">
                                </div>
                            @endif
                            @if($tenant->photo_identity)
                                <div class="col-auto">
                                    <img src="{{ asset('storage/' . $tenant->photo_identity) }}" alt="Foto Identitas" class="img-thumbnail" style="max-width: 96px; max-height: 96px;">
                                </div>
                            @endif
                            @if($tenant->photo_ktp)
                                <div class="col-auto">
                                    <img src="{{ asset('storage/' . $tenant->photo_ktp) }}" alt="Foto KTP" class="img-thumbnail" style="max-width: 96px; max-height: 96px;">
                                </div>
                            @endif
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Perbarui</button>
                            <a href="{{ route('tenants.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
