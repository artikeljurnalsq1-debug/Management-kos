<x-app-layout pageTitle="Edit Sewa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Edit Sewa</h4>
        <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('rentals.update', $rental->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="tenant_id" class="form-label">Penghuni <span class="text-danger">*</span></label>
                        <select name="tenant_id" id="tenant_id" class="form-select @error('tenant_id') is-invalid @enderror" required>
                            <option value="">Pilih Penghuni</option>
                            @foreach($tenants as $tenant)
                                <option value="{{ $tenant->id }}" {{ old('tenant_id', $rental->tenant_id) == $tenant->id ? 'selected' : '' }}>{{ $tenant->name }}@if($tenant->kos) ({{ $tenant->kos->name }})@endif</option>
                            @endforeach
                        </select>
                        @error('tenant_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="room_id" class="form-label">Kamar <span class="text-danger">*</span></label>
                        <select name="room_id" id="room_id" class="form-select @error('room_id') is-invalid @enderror" required>
                            <option value="">Pilih Kamar</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}" {{ old('room_id', $rental->room_id) == $room->id ? 'selected' : '' }}>{{ $room->room_number }} - {{ $room->floor }}@if($room->kos) ({{ $room->kos->name }})@endif</option>
                            @endforeach
                        </select>
                        @error('room_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="start_date" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="start_date" value="{{ old('start_date', $rental->start_date->format('Y-m-d')) }}" class="form-control @error('start_date') is-invalid @enderror" required>
                        @error('start_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="end_date" class="form-label">Tanggal Selesai</label>
                        <input type="date" name="end_date" id="end_date" value="{{ old('end_date', $rental->end_date ? $rental->end_date->format('Y-m-d') : '') }}" class="form-control @error('end_date') is-invalid @enderror">
                        @error('end_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="rent_price" class="form-label">Harga Sewa (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" data-currency name="rent_price" id="rent_price" value="{{ old('rent_price', $rental->rent_price) }}" class="form-control @error('rent_price') is-invalid @enderror" placeholder="0" required>
                        @error('rent_price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="deposit" class="form-label">Deposit (Rp)</label>
                        <input type="text" inputmode="numeric" data-currency name="deposit" id="deposit" value="{{ old('deposit', $rental->deposit) }}" class="form-control @error('deposit') is-invalid @enderror" placeholder="0">
                        @error('deposit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', $rental->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="completed" {{ old('status', $rental->status) === 'completed' ? 'selected' : '' }}>Selesai</option>
                            <option value="cancelled" {{ old('status', $rental->status) === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Catatan</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $rental->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
