<x-app-layout pageTitle="Laporan Kamar">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Ringkasan Kamar</h4>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-start border-4 border-primary shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Total Kamar</div>
                    <div class="fs-4 fw-bold text-primary">{{ $totalRooms }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-success shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Tersedia</div>
                    <div class="fs-4 fw-bold text-success">{{ $availableRooms }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-info shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Terisi</div>
                    <div class="fs-4 fw-bold text-info">{{ $occupiedRooms }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-warning shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Maintenance</div>
                    <div class="fs-4 fw-bold text-warning">{{ $maintenanceRooms }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-danger shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Nonaktif</div>
                    <div class="fs-4 fw-bold text-danger">{{ $inactiveRooms }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-secondary shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Okupansi</div>
                    <div class="fs-4 fw-bold text-secondary">{{ $occupancyRate }}%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Daftar Kamar</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">No. Kamar</th>
                            <th class="small text-uppercase text-secondary">Lantai</th>
                            <th class="small text-uppercase text-secondary">Tipe</th>
                            <th class="small text-uppercase text-secondary">Harga Bulanan</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rooms as $room)
                            <tr>
                                <td class="align-middle fw-medium">{{ $room->number }}</td>
                                <td class="align-middle">{{ $room->floor }}</td>
                                <td class="align-middle">{{ $room->type->name ?? '-' }}</td>
                                <td class="align-middle">Rp {{ number_format($room->price, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    @if ($room->status === 'available')
                                        <span class="badge bg-success">Tersedia</span>
                                    @elseif ($room->status === 'occupied')
                                        <span class="badge bg-primary">Terisi</span>
                                    @elseif ($room->status === 'maintenance')
                                        <span class="badge bg-warning text-dark">Maintenance</span>
                                    @elseif ($room->status === 'inactive')
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($room->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada data kamar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
