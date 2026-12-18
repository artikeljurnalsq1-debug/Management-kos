<x-app-layout pageTitle="Laporan Penghuni">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Ringkasan Penghuni</h4>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-start border-4 border-primary shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Total Penghuni</div>
                    <div class="fs-4 fw-bold text-primary">{{ $totalTenants }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-success shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Aktif</div>
                    <div class="fs-4 fw-bold text-success">{{ $activeTenants }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-danger shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Nonaktif</div>
                    <div class="fs-4 fw-bold text-danger">{{ $inactiveTenants }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-info shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Penghuni Baru</div>
                    <div class="fs-4 fw-bold text-info">{{ $newTenants }}</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.tenants') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
            </div>
            <div class="col-auto">
                <label class="form-label small">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-dark">Filter</button>
                @if (request('start_date') || request('end_date'))
                    <a href="{{ route('reports.tenants') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Daftar Penghuni</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Nama</th>
                            <th class="small text-uppercase text-secondary">No. Identitas</th>
                            <th class="small text-uppercase text-secondary">Telepon</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary">Jumlah Sewa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $tenant)
                            <tr>
                                <td class="align-middle fw-medium">{{ $tenant->name }}</td>
                                <td class="align-middle">{{ $tenant->identity_number }}</td>
                                <td class="align-middle">{{ $tenant->phone }}</td>
                                <td class="align-middle">
                                    @if ($tenant->status === 'active')
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="align-middle">{{ $tenant->rental_count ?? 0 }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada data penghuni.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
