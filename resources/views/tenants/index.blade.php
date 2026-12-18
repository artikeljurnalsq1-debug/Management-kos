<x-app-layout pageTitle="Penghuni">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Manajemen Penghuni</h4>
        @if(auth()->user()->role === 'tenant')
            @if($myProfile)
                <a class="btn btn-primary" href="{{ route('tenants.edit', $myProfile->id) }}">Perbarui Data Saya</a>
            @else
                <a class="btn btn-primary" href="{{ route('tenants.create') }}">Lengkapi Data Penyewa</a>
            @endif
        @elseif(in_array(auth()->user()->role, ['owner', 'admin']))
            <a class="btn btn-primary" href="{{ route('tenants.create') }}">Tambah Penghuni</a>
        @endif
    </div>

    <form method="GET" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col-md">
                <input type="text" name="search" class="form-control" placeholder="Cari nama / identitas / telepon..." value="{{ request('search') }}">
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
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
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
                            <th class="small text-uppercase text-secondary">Nama</th>
                            <th class="small text-uppercase text-secondary">Kos</th>
                            <th class="small text-uppercase text-secondary">No. KTP</th>
                            <th class="small text-uppercase text-secondary">Telepon</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tenants as $tenant)
                            <tr>
                                <td class="align-middle fw-medium">{{ $tenant->name }}</td>
                                <td class="align-middle">
                                    @if($tenant->kos_id)
                                        <span class="badge badge-soft-secondary">{{ $tenant->kos?->name ?? '-' }}</span>
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                </td>
                                <td class="align-middle text-muted">{{ $tenant->identity_number ?? '-' }}</td>
                                <td class="align-middle text-muted">{{ $tenant->phone ?? '-' }}</td>
                                <td class="align-middle">
                                    @if($tenant->status === 'active')
                                        <span class="badge badge-soft-success">Aktif</span>
                                    @else
                                        <span class="badge badge-soft-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="align-middle text-end text-nowrap">
                                    <a href="{{ route('tenants.show', $tenant->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                    @if(auth()->user()->role === 'owner' || auth()->user()->role === 'admin' || $tenant->user_id === auth()->id())
                                        <a href="{{ route('tenants.edit', $tenant->id) }}" class="btn btn-link btn-sm text-info p-0 me-2 text-decoration-none">Edit</a>
                                    @endif
                                    @if(auth()->user()->role === 'owner' || auth()->user()->role === 'admin')
                                        <form method="POST" action="{{ route('tenants.destroy', $tenant->id) }}" class="d-inline" onsubmit="return confirm('Hapus penghuni ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data penghuni</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
