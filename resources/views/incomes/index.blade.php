<x-app-layout pageTitle="Daftar Pemasukan">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Daftar Pemasukan</h4>
        <a href="{{ route('incomes.create') }}" class="btn btn-primary">+ Tambah Pemasukan</a>
    </div>

    <form method="GET" action="{{ route('incomes.index') }}" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi/ referensi..." class="form-control">
            </div>
            <div class="col">
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="rent" {{ request('category') === 'rent' ? 'selected' : '' }}>Sewa</option>
                    <option value="deposit" {{ request('category') === 'deposit' ? 'selected' : '' }}>Deposit</option>
                    <option value="late_fee" {{ request('category') === 'late_fee' ? 'selected' : '' }}>Denda</option>
                    <option value="laundry" {{ request('category') === 'laundry' ? 'selected' : '' }}>Laundry</option>
                    <option value="parking" {{ request('category') === 'parking' ? 'selected' : '' }}>Parkir</option>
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
                <a href="{{ route('incomes.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="kos-card p-3 mb-3 d-flex align-items-center gap-3">
        <span class="kos-stat-icon icon-soft-green"><i class="bi bi-cash-stack"></i></span>
        <div>
            <div class="text-muted small">Total Pemasukan</div>
            <div class="fs-4 fw-bold text-success">Rp {{ number_format($total, 0, ',', '.') }}</div>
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
                            <th class="small text-uppercase text-secondary">Referensi</th>
                            <th class="small text-uppercase text-secondary">Nominal</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomes as $income)
                            <tr>
                                <td class="align-middle">{{ $income->date->format('d M Y') }}</td>
                                <td class="align-middle">
                                    @switch($income->category)
                                        @case('rent')
                                            <span class="badge badge-soft-info">Sewa</span>
                                            @break
                                        @case('deposit')
                                            <span class="badge badge-soft-cyan">Deposit</span>
                                            @break
                                        @case('late_fee')
                                            <span class="badge badge-soft-warning">Denda</span>
                                            @break
                                        @case('laundry')
                                            <span class="badge badge-soft-secondary">Laundry</span>
                                            @break
                                        @case('parking')
                                            <span class="badge badge-soft-secondary">Parkir</span>
                                            @break
                                        @default
                                            <span class="badge badge-soft-secondary">Lainnya</span>
                                    @endswitch
                                </td>
                                <td class="align-middle">{{ $income->description ?? '-' }}</td>
                                <td class="align-middle">{{ $income->reference ?? '-' }}</td>
                                <td class="align-middle fw-medium text-success">Rp {{ number_format($income->amount, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    <a href="{{ route('incomes.show', $income->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada data pemasukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $incomes->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
