<x-app-layout pageTitle="Edit Kamar">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Edit Kamar {{ $room->room_number }}</h4>
        <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('rooms.update', $room->id) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="room_number" class="form-label">Nomor Kamar *</label>
                            <input type="text" name="room_number" id="room_number" value="{{ old('room_number', $room->room_number) }}" required class="form-control @error('room_number') is-invalid @enderror">
                            @error('room_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="floor" class="form-label">Lantai</label>
                                    <input type="text" name="floor" id="floor" value="{{ old('floor', $room->floor) }}" class="form-control @error('floor') is-invalid @enderror">
                                    @error('floor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="room_type" class="form-label">Tipe Kamar</label>
                                    <input type="text" name="room_type" id="room_type" value="{{ old('room_type', $room->room_type) }}" class="form-control @error('room_type') is-invalid @enderror">
                                    @error('room_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Harga Sewa (Rp) *</label>
                                    <input type="text" inputmode="numeric" data-currency name="price" id="price" value="{{ old('price', $room->price) }}" required class="form-control @error('price') is-invalid @enderror" placeholder="0">
                                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select name="status" id="status" class="form-select">
                                        <option value="available" @selected($room->status === 'available')>Tersedia</option>
                                        <option value="occupied" @selected($room->status === 'occupied')>Terisi</option>
                                        <option value="maintenance" @selected($room->status === 'maintenance')>Maintenance</option>
                                        <option value="inactive" @selected($room->status === 'inactive')>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="facilities" class="form-label">Fasilitas</label>
                            <textarea name="facilities" id="facilities" rows="2" class="form-control @error('facilities') is-invalid @enderror">{{ old('facilities', $room->facilities) }}</textarea>
                            @error('facilities')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $room->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="photo" class="form-label">Foto Kamar</label>
                            @if($room->photo)
                                <div class="mb-2">
                                    <img src="{{ asset('storage/' . $room->photo) }}" alt="Foto Kamar" class="img-thumbnail" style="max-width: 128px; max-height: 128px;">
                                </div>
                            @endif
                            <input type="file" name="photo" id="photo" accept="image/jpg,image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror">
                            @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Perbarui</button>
                            <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
