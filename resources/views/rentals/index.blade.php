<x-app-layout pageTitle="Daftar Sewa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Daftar Sewa</h4>
        @if(in_array(auth()->user()->role, ['owner', 'admin', 'tenant']))
            <a href="{{ route('rentals.create') }}" class="btn btn-primary">+ Tambah Sewa</a>
        @endif
    </div>

    <form method="GET" action="{{ route('rentals.index') }}" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / kamar / kos..." class="form-control">
            </div>
            <div class="col-md-3">
                <select name="kos_id" class="form-select">
                    <option value="">Semua Kos</option>
                    @foreach($kosList ?? [] as $kos)
                        <option value="{{ $kos->id }}" @selected((int) request('kos_id') === (int) $kos->id)>{{ $kos->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
                <a href="{{ route('rentals.index') }}" class="text-sm text-muted ms-2">Reset</a>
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
                            <th class="small text-uppercase text-secondary">Kos</th>
                            <th class="small text-uppercase text-secondary">Penghuni</th>
                            <th class="small text-uppercase text-secondary">Mulai</th>
                            <th class="small text-uppercase text-secondary">Selesai</th>
                            <th class="small text-uppercase text-secondary">Harga Sewa</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rentals as $rental)
                            <tr>
                                <td class="align-middle">{{ $rental->room->room_number }}</td>
                                <td class="align-middle">
                                    @if($rental->kos_id)
                                        <span class="badge badge-soft-secondary">{{ $rental->room?->kos?->name ?? '-' }}</span>
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                </td>
                                <td class="align-middle">{{ $rental->tenant->name }}</td>
                                <td class="align-middle">{{ $rental->start_date->format('d M Y') }}</td>
                                <td class="align-middle">{{ $rental->end_date ? $rental->end_date->format('d M Y') : '-' }}</td>
                                <td class="align-middle">Rp {{ number_format($rental->rent_price, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    @if($rental->status === 'active')
                                        <span class="badge badge-soft-success">Aktif</span>
                                    @elseif($rental->status === 'completed')
                                        <span class="badge badge-soft-secondary">Selesai</span>
                                    @else
                                        <span class="badge badge-soft-secondary">Dibatalkan</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <a href="{{ route('rentals.show', $rental->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                    @if(auth()->user()->role === 'owner')
                                        <a href="{{ route('rentals.edit', $rental->id) }}" class="btn btn-link btn-sm text-info p-0 me-2 text-decoration-none">Edit</a>
                                        <form action="{{ route('rentals.destroy', $rental->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Tidak ada data sewa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $rentals->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
