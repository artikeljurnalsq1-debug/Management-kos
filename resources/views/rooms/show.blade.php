<x-app-layout pageTitle="Detail Kamar">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Kamar {{ $room->room_number }}</h4>
        <div class="d-flex gap-2">
            <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
            @if(auth()->user()->role === 'owner')
                <a href="{{ route('rooms.edit', $room->id) }}" class="btn btn-primary btn-sm">Edit</a>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            @if($room->photo)
                <div class="mb-3">
                    <img src="{{ asset('storage/' . $room->photo) }}" alt="Foto Kamar" class="img-fluid rounded">
                </div>
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-muted small">Nomor Kamar</div>
                    <div class="fw-medium">{{ $room->room_number }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Lantai</div>
                    <div class="fw-medium">{{ $room->floor ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Tipe</div>
                    <div class="fw-medium">{{ $room->room_type ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Harga Sewa</div>
                    <div class="fw-medium">Rp {{ number_format($room->price, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Status</div>
                    <div>
                        @if($room->status === 'available')
                            <span class="badge bg-success">Tersedia</span>
                        @elseif($room->status === 'occupied')
                            <span class="badge bg-primary">Terisi</span>
                        @elseif($room->status === 'maintenance')
                            <span class="badge bg-warning text-dark">Maintenance</span>
                        @else
                            <span class="badge bg-secondary">Nonaktif</span>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Fasilitas</div>
                    <div class="fw-medium">{{ $room->facilities ?? '-' }}</div>
                </div>
                <div class="col-12">
                    <div class="text-muted small">Deskripsi</div>
                    <div class="fw-medium">{{ $room->description ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold text-dark mb-3">Riwayat Sewa</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Penghuni</th>
                            <th class="small text-uppercase text-secondary">Mulai</th>
                            <th class="small text-uppercase text-secondary">Selesai</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($room->rentals as $rental)
                            <tr>
                                <td class="align-middle">{{ $rental->tenant->name ?? '-' }}</td>
                                <td class="align-middle">{{ $rental->start_date->format('d M Y') }}</td>
                                <td class="align-middle">{{ $rental->end_date ? $rental->end_date->format('d M Y') : '-' }}</td>
                                <td class="align-middle">{{ ucfirst($rental->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat sewa</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
