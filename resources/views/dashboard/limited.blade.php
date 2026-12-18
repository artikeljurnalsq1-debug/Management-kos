<x-app-layout pageTitle="Dashboard">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Dashboard</h4>
            <span class="text-muted small">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
        </div>
    </div>

    @if(auth()->user()->role === 'tenant' && isset($unpaidCount) && $unpaidCount > 0)
        <div class="alert alert-warning border-0 shadow-sm d-flex gap-2 align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                <strong>Perhatian:</strong> Anda memiliki <strong>{{ $unpaidCount }}</strong> tagihan yang belum dibayar.
                Silakan lakukan pembayaran melalui menu <a href="{{ route('payments.create') }}" class="alert-link">Pembayaran</a>.
            </div>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kos-card p-3 h-100 d-flex flex-column gap-2">
                <span class="kos-stat-icon icon-soft-blue"><i class="bi bi-buildings"></i></span>
                <div>
                    <div class="fs-5 fw-bold text-dark">{{ $totalRooms }}</div>
                    <div class="text-muted small">Total Kamar</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kos-card p-3 h-100 d-flex flex-column gap-2">
                <span class="kos-stat-icon icon-soft-green"><i class="bi bi-door-open"></i></span>
                <div>
                    <div class="fs-5 fw-bold text-dark">{{ $availableRooms }}</div>
                    <div class="text-muted small">Kamar Tersedia</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kos-card p-3 h-100 d-flex flex-column gap-2">
                <span class="kos-stat-icon icon-soft-indigo"><i class="bi bi-door-closed"></i></span>
                <div>
                    <div class="fs-5 fw-bold text-dark">{{ $occupiedRooms }}</div>
                    <div class="text-muted small">Kamar Terisi</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kos-card p-3 h-100 d-flex flex-column gap-2">
                <span class="kos-stat-icon icon-soft-orange"><i class="bi bi-tools"></i></span>
                <div>
                    <div class="fs-5 fw-bold text-dark">{{ $maintenanceRooms }}</div>
                    <div class="text-muted small">Maintenance</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kos-card p-3 h-100 d-flex flex-column gap-2">
                <span class="kos-stat-icon icon-soft-green"><i class="bi bi-people"></i></span>
                <div>
                    <div class="fs-5 fw-bold text-dark">{{ $activeTenants }}</div>
                    <div class="text-muted small">Penghuni Aktif</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kos-card p-3 h-100 d-flex flex-column gap-2">
                <span class="kos-stat-icon icon-soft-cyan"><i class="bi bi-person-plus"></i></span>
                <div>
                    <div class="fs-5 fw-bold text-dark">{{ $newTenants }}</div>
                    <div class="text-muted small">Baru Bulan Ini</div>
                </div>
            </div>
        </div>
    </div>

    <div class="kos-card">
        <div class="kos-card-header">
            <h6 class="fw-semibold text-dark mb-0">Kamar Belum Terisi</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-kos">
                <thead>
                    <tr>
                        <th class="small text-uppercase text-secondary">No Kamar</th>
                        <th class="small text-uppercase text-secondary">Lantai</th>
                        <th class="small text-uppercase text-secondary">Tipe</th>
                        <th class="small text-uppercase text-secondary">Harga</th>
                        <th class="small text-uppercase text-secondary">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($availableRoomsList as $room)
                        <tr>
                            <td class="align-middle"><a href="{{ route('rooms.show', $room->id) }}" class="text-decoration-none fw-medium text-kos-primary">{{ $room->room_number }}</a></td>
                            <td class="align-middle small">{{ $room->floor }}</td>
                            <td class="align-middle small">{{ $room->room_type }}</td>
                            <td class="align-middle small fw-medium">Rp {{ number_format($room->price, 0, ',', '.') }}</td>
                            <td class="align-middle">
                                <span class="badge badge-soft-success">Tersedia</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Semua kamar sudah terisi</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>