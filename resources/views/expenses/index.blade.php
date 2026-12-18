<x-app-layout pageTitle="Daftar Pengeluaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Daftar Pengeluaran</h4>
        <a href="{{ route('expenses.create') }}" class="btn btn-primary">+ Tambah Pengeluaran</a>
    </div>

    <form method="GET" action="{{ route('expenses.index') }}" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi/ vendor..." class="form-control">
            </div>
            <div class="col">
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="electricity" {{ request('category') === 'electricity' ? 'selected' : '' }}>Listrik</option>
                    <option value="water" {{ request('category') === 'water' ? 'selected' : '' }}>Air</option>
                    <option value="internet" {{ request('category') === 'internet' ? 'selected' : '' }}>Internet</option>
                    <option value="cleaning" {{ request('category') === 'cleaning' ? 'selected' : '' }}>Kebersihan</option>
                    <option value="maintenance" {{ request('category') === 'maintenance' ? 'selected' : '' }}>Perawatan</option>
                    <option value="salary" {{ request('category') === 'salary' ? 'selected' : '' }}>Gaji</option>
                    <option value="security" {{ request('category') === 'security' ? 'selected' : '' }}>Keamanan</option>
                    <option value="tax" {{ request('category') === 'tax' ? 'selected' : '' }}>Pajak</option>
                    <option value="equipment" {{ request('category') === 'equipment' ? 'selected' : '' }}>Peralatan</option>
                    <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Lainnya</option>
                </select>
            </div>
            <div class="col">
                <select name="month" class="form-select">
                    <option value="">Semua Bulan</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ request('month') == $m ? 'selected' : '' }}>{{ Carbon\Carbon::create()->month($m)->format('F') }}</option>
                    @endfor
                </select>
            </div>
            <div class="col">
                <input type="number" name="year" value="{{ request('year') }}" placeholder="Tahun" min="2020" max="2099" class="form-control">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="kos-card p-3 mb-3 d-flex align-items-center gap-3">
        <span class="kos-stat-icon icon-soft-red"><i class="bi bi-cart-x"></i></span>
        <div>
            <div class="text-muted small">Total Pengeluaran</div>
            <div class="fs-4 fw-bold text-danger">Rp {{ number_format($total, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="kos-card">
        <div class="p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-kos">
                    <thead>
                        <tr>
                            <th class="small text-uppercase text-secondary">Tanggal</th>
                            <th class="small text-uppercase text-secondary">Kategori</th>
                            <th class="small text-uppercase text-secondary">Deskripsi</th>
                            <th class="small text-uppercase text-secondary">Vendor</th>
                            <th class="small text-uppercase text-secondary">Nominal</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $expense)
                            <tr>
                                <td class="align-middle">{{ $expense->date->format('d M Y') }}</td>
                                <td class="align-middle">
                                    @switch($expense->category)
                                        @case('electricity')
                                            <span class="badge badge-soft-warning">Listrik</span>
                                            @break
                                        @case('water')
                                            <span class="badge badge-soft-cyan">Air</span>
                                            @break
                                        @case('internet')
                                            <span class="badge badge-soft-cyan">Internet</span>
                                            @break
                                        @case('cleaning')
                                            <span class="badge badge-soft-secondary">Kebersihan</span>
                                            @break
                                        @case('maintenance')
                                            <span class="badge badge-soft-warning">Perawatan</span>
                                            @break
                                        @case('salary')
                                            <span class="badge badge-soft-info">Gaji</span>
                                            @break
                                        @case('security')
                                            <span class="badge badge-soft-secondary">Keamanan</span>
                                            @break
                                        @case('tax')
                                            <span class="badge badge-soft-secondary">Pajak</span>
                                            @break
                                        @case('equipment')
                                            <span class="badge badge-soft-cyan">Peralatan</span>
                                            @break
                                        @default
                                            <span class="badge badge-soft-secondary">Lainnya</span>
                                    @endswitch
                                </td>
                                <td class="align-middle">{{ $expense->description ?? '-' }}</td>
                                <td class="align-middle">{{ $expense->vendor ?? '-' }}</td>
                                <td class="align-middle fw-medium text-danger">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    <a href="{{ route('expenses.show', $expense->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada data pengeluaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $expenses->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
