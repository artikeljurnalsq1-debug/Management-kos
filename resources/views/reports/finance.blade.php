<x-app-layout pageTitle="Laporan Keuangan">
    @php
        $categoryLabels = [
            'rent' => 'Sewa',
            'deposit' => 'Deposit',
            'late_fee' => 'Denda',
            'laundry' => 'Laundry',
            'parking' => 'Parkir',
            'other' => 'Lainnya',
            'electricity' => 'Listrik',
            'water' => 'Air',
            'internet' => 'Internet',
            'cleaning' => 'Kebersihan',
            'maintenance' => 'Perbaikan',
            'salary' => 'Gaji',
            'security' => 'Keamanan',
            'tax' => 'Pajak',
            'equipment' => 'Peralatan',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Ringkasan Keuangan</h4>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-start border-4 border-success shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Total Pemasukan</div>
                    <div class="fs-4 fw-bold text-success">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-danger shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Total Pengeluaran</div>
                    <div class="fs-4 fw-bold text-danger">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-primary shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Pendapatan Bersih</div>
                    <div class="fs-4 fw-bold text-primary">Rp {{ number_format($netIncome, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.finance') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small">Periode</label>
                <select name="period" class="form-select">
                    <option value="">Semua</option>
                    <option value="today" {{ request('period') === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="week" {{ request('period') === 'week' ? 'selected' : '' }}>Minggu Ini</option>
                    <option value="month" {{ request('period') === 'month' ? 'selected' : '' }}>Bulan Ini</option>
                    <option value="year" {{ request('period') === 'year' ? 'selected' : '' }}>Tahun Ini</option>
                </select>
            </div>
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
                @if (request('period') || request('start_date') || request('end_date'))
                    <a href="{{ route('reports.finance') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Pemasukan per Kategori</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Kategori</th>
                            <th class="small text-uppercase text-secondary">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($incomeByCategory as $category => $amount)
                            <tr>
                                <td class="align-middle fw-medium">{{ $categoryLabels[$category] ?? ucfirst(str_replace('_', ' ', $category)) }}</td>
                                <td class="align-middle">Rp {{ number_format($amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">Tidak ada data pemasukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Pengeluaran per Kategori</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Kategori</th>
                            <th class="small text-uppercase text-secondary">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expenseByCategory as $category => $amount)
                            <tr>
                                <td class="align-middle fw-medium">{{ $categoryLabels[$category] ?? ucfirst(str_replace('_', ' ', $category)) }}</td>
                                <td class="align-middle">Rp {{ number_format($amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">Tidak ada data pengeluaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Riwayat Pemasukan</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Tanggal</th>
                            <th class="small text-uppercase text-secondary">Kategori</th>
                            <th class="small text-uppercase text-secondary">Deskripsi</th>
                            <th class="small text-uppercase text-secondary">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($incomes as $income)
                            <tr>
                                <td class="align-middle">{{ $income->date->format('d/m/Y') }}</td>
                                <td class="align-middle">
                                    <span class="badge bg-success">{{ $categoryLabels[$income->category] ?? ucfirst(str_replace('_', ' ', $income->category)) }}</span>
                                </td>
                                <td class="align-middle">{{ $income->description ?? '-' }}</td>
                                <td class="align-middle text-success fw-medium">Rp {{ number_format($income->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Tidak ada riwayat pemasukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Riwayat Pengeluaran</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Tanggal</th>
                            <th class="small text-uppercase text-secondary">Kategori</th>
                            <th class="small text-uppercase text-secondary">Deskripsi</th>
                            <th class="small text-uppercase text-secondary">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expenses as $expense)
                            <tr>
                                <td class="align-middle">{{ $expense->date->format('d/m/Y') }}</td>
                                <td class="align-middle">
                                    <span class="badge bg-danger">{{ $categoryLabels[$expense->category] ?? ucfirst(str_replace('_', ' ', $expense->category)) }}</span>
                                </td>
                                <td class="align-middle">{{ $expense->description ?? '-' }}</td>
                                <td class="align-middle text-danger fw-medium">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Tidak ada riwayat pengeluaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
