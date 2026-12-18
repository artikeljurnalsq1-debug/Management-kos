<x-app-layout pageTitle="Analisis Keuangan">
    @php
        $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Analisis Keuangan</h4>
            <div class="small text-muted">
                Pemasukan, pengeluaran, dan laba bersih
                @if($activeKos)
                    &middot; kos aktif: <span class="fw-semibold">{{ $activeKos->name }}</span>
                    <span class="text-muted">(gunakan pemilih kos di sidebar bila ingin analisis kos lain)</span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('incomes.create') }}" class="btn btn-sm btn-success">+ Catat Pemasukan</a>
            <a href="{{ route('expenses.create') }}" class="btn btn-sm btn-outline-danger">+ Catat Pengeluaran</a>
            <a href="{{ route('reports.finance') }}" class="btn btn-sm btn-outline-secondary">Laporan Keuangan</a>
        </div>
    </div>

    {{-- Filter periode --}}
    <form method="GET" action="{{ route('finance-analysis.index') }}" class="kos-card p-3 mb-3">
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
                <label class="form-label small">Bulan</label>
                <select name="month" class="form-select">
                    <option value="">-</option>
                    @foreach (range(1, 12) as $m)
                        <option value="{{ $m }}" {{ (string) request('month') === (string) $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->locale('id')->isoFormat('MMMM') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small">Tahun</label>
                <input type="number" name="year" min="2000" max="2100" value="{{ request('year') }}" class="form-control" placeholder="2026">
            </div>
            <div class="col-auto">
                <label class="form-label small">Dari</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
            </div>
            <div class="col-auto">
                <label class="form-label small">Sampai</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                @if (request()->hasAny(['period', 'start_date', 'end_date', 'month', 'year']))
                    <a href="{{ route('finance-analysis.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </div>
        <div class="form-text mt-2">
            Data dihitung dari kasus kos yang sedang aktif. Tanpa filter, seluruh riwayat ikut dianalisis.
        </div>
    </form>

    {{-- Ringkasan --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-green"><i class="bi bi-cash-stack"></i></span>
                <div class="overflow-hidden">
                    <div class="text-muted small">Total Pemasukan</div>
                    <div class="fs-5 fw-bold text-success text-truncate">{{ $rp($totalIncome) }}</div>
                    <div class="small text-muted">{{ $incomeByCategory->count() }} kategori &middot; sewa {{ $rp($rentIncome) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-red"><i class="bi bi-cart-x"></i></span>
                <div class="overflow-hidden">
                    <div class="text-muted small">Total Pengeluaran</div>
                    <div class="fs-5 fw-bold text-danger text-truncate">{{ $rp($totalExpense) }}</div>
                    <div class="small text-muted">{{ $expenseByCategory->count() }} kategori &middot; rasio {{ $expenseRatio }}%</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-blue"><i class="bi bi-graph-up-arrow"></i></span>
                <div class="overflow-hidden">
                    <div class="text-muted small">Jasa Bersih / Laba Bersih</div>
                    <div class="fs-5 fw-bold {{ $netIncome >= 0 ? 'text-primary' : 'text-danger' }} text-truncate">
                        {{ $netIncome < 0 ? '-' : '' }}{{ $rp(abs($netIncome)) }}
                    </div>
                    <div class="small text-muted">{{ $netIncome >= 0 ? 'Surplus' : 'Rugi' }} pada periode ini</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-cyan"><i class="bi bi-percent"></i></span>
                <div class="overflow-hidden">
                    <div class="text-muted small">Margin Keuntungan</div>
                    <div class="fs-5 fw-bold text-info">{{ $marginPercent }}%</div>
                    <div class="small text-muted">okupansi {{ $occupancyRate }}% &middot; {{ $activeTenants }} penyewa aktif</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Grafik --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="kos-card h-100">
                <div class="kos-card-header">
                    <h6 class="fw-semibold mb-0">Tren 12 Bulan Terakhir</h6>
                </div>
                <div class="card-body">
                    <canvas id="analysisTrendChart" height="140"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="kos-card h-100">
                <div class="kos-card-header">
                    <h6 class="fw-semibold mb-0">Komposisi Pengeluaran</h6>
                </div>
                <div class="card-body">
                    <canvas id="analysisExpenseChart" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Rincian pemasukan & pengeluaran --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="kos-card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Pemasukan</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-kos">
                            <thead>
                                <tr>
                                    <th class="small text-uppercase text-secondary">Sumber</th>
                                    <th class="small text-uppercase text-secondary text-end">Jumlah</th>
                                    <th class="small text-uppercase text-secondary text-end">Porsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($incomeByCategory as $row)
                                    <tr>
                                        <td>
                                            <span class="fw-medium">{{ $row['label'] }}</span>
                                            <span class="badge badge-soft-success">{{ $row['count'] }} transaksi</span>
                                        </td>
                                        <td class="text-end text-success fw-semibold">{{ $rp($row['total']) }}</td>
                                        <td class="text-end">{{ $row['percent'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Belum ada pemasukan tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <td class="fw-bold">Total Pemasukan</td>
                                    <td class="text-end fw-bold text-success">{{ $rp($totalIncome) }}</td>
                                    <td class="text-end fw-bold">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="small text-muted mt-2">
                        Pendapatan hasil kos (sewa kamar) {{ $rp($rentIncome) }} &middot; pemasukan lain {{ $rp($otherIncome) }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="kos-card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Pengeluaran</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-kos">
                            <thead>
                                <tr>
                                    <th class="small text-uppercase text-secondary">Pos Biaya</th>
                                    <th class="small text-uppercase text-secondary text-end">Jumlah</th>
                                    <th class="small text-uppercase text-secondary text-end">Porsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($expenseByCategory as $row)
                                    <tr>
                                        <td>
                                            <span class="fw-medium">{{ $row['label'] }}</span>
                                            <span class="badge badge-soft-danger">{{ $row['count'] }} transaksi</span>
                                        </td>
                                        <td class="text-end text-danger fw-semibold">{{ $rp($row['total']) }}</td>
                                        <td class="text-end">{{ $row['percent'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Belum ada pengeluaran tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <td class="fw-bold">Total Pengeluaran</td>
                                    <td class="text-end fw-bold text-danger">{{ $rp($totalExpense) }}</td>
                                    <td class="text-end fw-bold">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="small text-muted mt-2">
                        Rata-rata per bulan: pemasukan {{ $rp($avgMonthlyIncome) }} &middot; pengeluaran {{ $rp($avgMonthlyExpense) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Analisis otomatis --}}
    <div class="kos-card mb-3">
        <div class="kos-card-header">
            <h6 class="fw-semibold mb-1">Analisis &amp; Rekomendasi</h6>
            <div class="small text-muted">Ringkasan otomatis untuk membantu pengambilan keputusan manajemen keuangan kos.</div>
        </div>
            <div class="d-flex flex-column gap-2">
                @forelse ($insights as $item)
                    <div class="alert alert-{{ $item['type'] }} py-2 px-3 mb-0 small">
                        {{ $item['text'] }}
                    </div>
                @empty
                    <div class="text-muted small">Belum ada analisis tersedia.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Okupansi --}}
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="kos-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Okupansi Kamar</div>
                    <div class="fs-4 fw-bold">{{ $occupancyRate }}%</div>
                    <div class="progress mt-2" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: {{ $occupancyRate }}%"></div>
                    </div>
                    <div class="small text-muted mt-2">
                        {{ $occupiedRooms }} terisi &middot; {{ $availableRooms }} kosong &middot; total {{ $totalRooms }} kamar
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kos-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Rata-rata Laba Bersih / Bulan</div>
                    <div class="fs-4 fw-bold {{ $avgMonthlyNet >= 0 ? 'text-primary' : 'text-danger' }}">
                        {{ $avgMonthlyNet < 0 ? '-' : '' }}{{ $rp(abs($avgMonthlyNet)) }}
                    </div>
                    <div class="small text-muted mt-2">dihitung dari {{ $monthsCount }} bulan berdata</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kos-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Penyewa Aktif</div>
                    <div class="fs-4 fw-bold">{{ $activeTenants }}</div>
                    <div class="small text-muted mt-2">sumber utama pemasukan: sewa kamar {{ $rp($rentIncome) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat terbaru --}}
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="kos-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold mb-0">Pemasukan Terakhir</h6>
                        <a href="{{ route('incomes.index') }}" class="small">Lihat semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-kos">
                            <thead>
                                <tr>
                                    <th class="small text-uppercase text-secondary">Tanggal</th>
                                    <th class="small text-uppercase text-secondary">Keterangan</th>
                                    <th class="small text-uppercase text-secondary text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentIncomes as $income)
                                    <tr>
                                        <td>{{ optional($income->date)->format('d/m/Y') }}</td>
                                        <td>
                                            {{ $income->description ?? '-' }}
                                            <span class="badge badge-soft-success">
                                                {{ \App\Http\Controllers\FinanceAnalysisController::INCOME_LABELS[$income->category] ?? ucfirst(str_replace('_', ' ', $income->category)) }}
                                            </span>
                                        </td>
                                        <td class="text-end text-success fw-medium">{{ $rp($income->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada pemasukan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="kos-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold mb-0">Pengeluaran Terakhir</h6>
                        <a href="{{ route('expenses.index') }}" class="small">Lihat semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-kos">
                            <thead>
                                <tr>
                                    <th class="small text-uppercase text-secondary">Tanggal</th>
                                    <th class="small text-uppercase text-secondary">Keterangan</th>
                                    <th class="small text-uppercase text-secondary text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentExpenses as $expense)
                                    <tr>
                                        <td>{{ optional($expense->date)->format('d/m/Y') }}</td>
                                        <td>
                                            {{ $expense->description ?? $expense->vendor ?? '-' }}
                                            <span class="badge badge-soft-danger">
                                                {{ \App\Http\Controllers\FinanceAnalysisController::EXPENSE_LABELS[$expense->category] ?? ucfirst(str_replace('_', ' ', $expense->category)) }}
                                            </span>
                                        </td>
                                        <td class="text-end text-danger fw-medium">{{ $rp($expense->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada pengeluaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const expenseLabels = @json($expenseByCategory->pluck('label'));
        const expenseTotals = @json($expenseByCategory->pluck('total')->map(fn ($v) => (float) $v));

        new Chart(document.getElementById('analysisTrendChart'), {
            type: 'bar',
            data: {
                labels: @json($monthLabels),
                datasets: [
                    { label: 'Pemasukan', data: @json($incomeData), backgroundColor: '#00a050' },
                    { label: 'Pengeluaran', data: @json($expenseData), backgroundColor: '#f09000' },
                    { label: 'Laba Bersih', type: 'line', data: @json($netData), borderColor: '#1050f0', backgroundColor: 'rgba(16, 80, 240, 0.15)', tension: 0.3, fill: true, yAxisID: 'y' }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } } },
                plugins: { legend: { position: 'bottom' } }
            }
        });

        new Chart(document.getElementById('analysisExpenseChart'), {
            type: 'doughnut',
            data: {
                labels: expenseLabels,
                datasets: [{
                    data: expenseTotals,
                    backgroundColor: ['#1050f0', '#f09000', '#e01020', '#0e8fc4', '#5b34d1', '#00a050', '#ec4899', '#64748b', '#94a3b8', '#0c3fd0']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: { callbacks: { label: ctx => ctx.label + ': Rp ' + Number(ctx.parsed).toLocaleString('id-ID') } }
                }
            }
        });
    </script>
</x-app-layout>
