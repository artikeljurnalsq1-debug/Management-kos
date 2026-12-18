<x-app-layout pageTitle="Kamar">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Manajemen Kamar</h4>
        @if(auth()->user()->role === 'owner')
            <a class="btn btn-primary" href="{{ route('rooms.create') }}">Tambah Kamar</a>
        @endif
    </div>

    <form method="GET" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col-md">
                <input type="text" name="search" class="form-control" placeholder="Cari nomor kamar..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="available" @selected(request('status') === 'available')>Tersedia</option>
                    <option value="occupied" @selected(request('status') === 'occupied')>Terisi</option>
                    <option value="maintenance" @selected(request('status') === 'maintenance')>Maintenance</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="floor" class="form-select">
                    <option value="">Semua Lantai</option>
                    @foreach($floors as $floor)
                        <option value="{{ $floor }}" @selected(request('floor') === $floor)>{{ $floor }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
        </div>
    </form>

    <div class="kos-card">
        <div class="p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-kos">
                    <thead>
                        <tr>
                            <th class="small text-uppercase text-secondary">Kamar</th>
                            <th class="small text-uppercase text-secondary">Lantai</th>
                            <th class="small text-uppercase text-secondary">Tipe</th>
                            <th class="small text-uppercase text-secondary">Harga</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rooms as $room)
                            <tr>
                                <td class="align-middle fw-medium">{{ $room->room_number }}</td>
                                <td class="align-middle text-muted">{{ $room->floor ?? '-' }}</td>
                                <td class="align-middle text-muted">{{ $room->room_type ?? '-' }}</td>
                                <td class="align-middle text-muted">Rp {{ number_format($room->price, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    @if($room->status === 'available')
                                        <span class="badge badge-soft-success">Tersedia</span>
                                    @elseif($room->status === 'occupied')
                                        <span class="badge badge-soft-info">Terisi</span>
                                    @elseif($room->status === 'maintenance')
                                        <span class="badge badge-soft-warning">Maintenance</span>
                                    @else
                                        <span class="badge badge-soft-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="align-middle text-end text-nowrap">
                                    <a href="{{ route('rooms.show', $room->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                    @if(auth()->user()->role === 'owner')
                                        <a href="{{ route('rooms.edit', $room->id) }}" class="btn btn-link btn-sm text-info p-0 me-2 text-decoration-none">Edit</a>
                                        <form method="POST" action="{{ route('rooms.destroy', $room->id) }}" class="d-inline" onsubmit="return confirm('Hapus kamar ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data kamar</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">
                {{ $rooms->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
