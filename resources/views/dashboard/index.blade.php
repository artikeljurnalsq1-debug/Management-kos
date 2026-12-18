<x-app-layout pageTitle="Dashboard">
    @php
        $curMonth = (int) date('n');
        $startMonth = max(1, $curMonth - 5);
        $labels6 = $inc6 = $exp6 = [];
        for ($m = $startMonth; $m <= $curMonth; $m++) {
            $labels6[] = $monthLabels[$m - 1];
            $inc6[] = $incomeData[$m - 1];
            $exp6[] = $expenseData[$m - 1];
        }
        $trendClass = fn ($v) => $v < 0 ? 'text-danger' : 'text-success';
        $trendArrow = fn ($v) => $v < 0 ? 'bi-arrow-down-right' : 'bi-arrow-up-right';
    @endphp

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('rooms.index') }}" class="kos-card p-2 mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-search text-muted ms-2"></i>
        <input type="text" name="search" class="form-control border-0 shadow-none bg-transparent"
            placeholder="Cari kamar, penghuni, invoice, atau transaksi...">
        <span class="text-muted small pe-2 d-none d-md-inline">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
    </form>

    {{-- Sambutan + Aksi Cepat --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="kos-card h-100 p-4 text-white" style="background: linear-gradient(135deg, #001a4d 0%, #0a3ec8 100%);">
                <h4 class="fw-bold mb-1">Selamat Datang, {{ auth()->user()->name }}</h4>
                <p class="mb-3" style="color:#c3d2f0;">
                    Kelola kos lebih mudah, cepat dan efisien dengan sistem manajemen kos yang terintegrasi.
                </p>
                <div class="small" style="color:#9db4e6;">
                    <i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="kos-card h-100 p-4">
                <h6 class="fw-semibold mb-3">Aksi Cepat</h6>
                <div class="row g-2">
                    @if(auth()->user()->role === 'owner')
                        <div class="col-6">
                            <a href="{{ route('rooms.create') }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none border h-100">
                                <span class="kos-stat-icon icon-soft-blue" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-building-add"></i></span>
                                <span class="small fw-medium text-dark">Tambah Kamar</span>
                            </a>
                        </div>
                    @endif
                    @if(in_array(auth()->user()->role, ['owner', 'admin']))
                        <div class="col-6">
                            <a href="{{ route('tenants.create') }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none border h-100">
                                <span class="kos-stat-icon icon-soft-green" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-person-plus"></i></span>
                                <span class="small fw-medium text-dark">Tambah Penghuni</span>
                            </a>
                        </div>
                    @endif
                    @if(auth()->user()->role === 'owner')
                        <div class="col-6">
                            <a href="{{ route('invoices.create') }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none border h-100">
                                <span class="kos-stat-icon icon-soft-orange" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-receipt"></i></span>
                                <span class="small fw-medium text-dark">Buat Tagihan</span>
                            </a>
                        </div>
                    @endif
                    @if(in_array(auth()->user()->role, ['owner', 'admin']))
                        <div class="col-6">
                            <a href="{{ route('payments.create') }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none border h-100">
                                <span class="kos-stat-icon icon-soft-indigo" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-cash-coin"></i></span>
                                <span class="small fw-medium text-dark">Input Pembayaran</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('expenses.create') }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none border h-100">
                                <span class="kos-stat-icon icon-soft-red" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-cart-plus"></i></span>
                                <span class="small fw-medium text-dark">Input Pengeluaran</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-blue"><i class="bi bi-buildings"></i></span>
                <div>
                    <div class="text-muted small">Total Kamar</div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalRooms }}</div>
                    <div class="small text-muted">{{ $occupancyRate }}% terisi</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-indigo"><i class="bi bi-people"></i></span>
                <div>
                    <div class="text-muted small">Penghuni Aktif</div>
                    <div class="fs-4 fw-bold text-dark">{{ $activeTenants }}</div>
                    <div class="small {{ $trendClass($tenantTrend) }}">
                        <i class="bi {{ $trendArrow($tenantTrend) }}"></i>{{ abs($tenantTrend) }}% dari bulan lalu
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-green"><i class="bi bi-door-open"></i></span>
                <div>
                    <div class="text-muted small">Kamar Tersedia</div>
                    <div class="fs-4 fw-bold text-success">{{ $availableRooms }}</div>
                    <div class="small text-muted">siap disewakan</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kos-card p-3 h-100 d-flex align-items-center gap-3">
                <span class="kos-stat-icon icon-soft-cyan"><i class="bi bi-door-closed"></i></span>
                <div>
                    <div class="text-muted small">Kamar Terisi</div>
                    <div class="fs-4 fw-bold text-dark">{{ $occupiedRooms }}</div>
                    <div class="small text-muted">{{ $maintenanceRooms }} maintenance</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Grafik Keuangan + Ringkasan --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="kos-card h-100">
                <div class="kos-card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-semibold mb-0">Grafik Keuangan</h6>
                        <div class="small text-muted">Perbandingan pemasukan &amp; pengeluaran 6 bulan terakhir</div>
                    </div>
                    <span class="badge badge-soft-info">Pemasukan vs Pengeluaran</span>
                </div>
                <div class="card-body">
                    <canvas id="financeChart" height="150"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="kos-card h-100">
                <div class="kos-card-header">
                    <h6 class="fw-semibold mb-0">Ringkasan Keuangan</h6>
                </div>
                <div class="p-3 d-flex flex-column gap-2">
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3" style="background:#e1f7ec;">
                        <div>
                            <div class="small text-muted">Pemasukan (Bulan Ini)</div>
                            <div class="fw-bold text-success">Rp {{ number_format($monthlyIncome, 0, ',', '.') }}</div>
                        </div>
                        <span class="small {{ $trendClass($incomeTrend) }} fw-semibold">
                            <i class="bi {{ $trendArrow($incomeTrend) }}"></i>{{ abs($incomeTrend) }}%
                        </span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3" style="background:#fff2e0;">
                        <div>
                            <div class="small text-muted">Pengeluaran (Bulan Ini)</div>
                            <div class="fw-bold text-danger">Rp {{ number_format($monthlyExpense, 0, ',', '.') }}</div>
                        </div>
                        <span class="small {{ $trendClass(-$expenseTrend) }} fw-semibold">
                            <i class="bi {{ $trendArrow(-$expenseTrend) }}"></i>{{ abs($expenseTrend) }}%
                        </span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3" style="background:#e8efff;">
                        <div>
                            <div class="small text-muted">Pendapatan Bersih</div>
                            <div class="fw-bold text-kos-primary">Rp {{ number_format($netIncome, 0, ',', '.') }}</div>
                        </div>
                        <span class="kos-stat-icon icon-soft-blue" style="width:36px;height:36px;font-size:1rem;"><i class="bi bi-graph-up-arrow"></i></span>
                    </div>
                    <div class="small text-muted mt-1">
                        <i class="bi bi-receipt me-1"></i>Total tagihan belum dibayar: <strong>Rp {{ number_format($unpaidInvoices, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Status Kamar + Aktivitas + Jadwal --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="kos-card h-100">
                <div class="kos-card-header">
                    <h6 class="fw-semibold mb-0">Status Kamar</h6>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="180"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="kos-card h-100">
                <div class="kos-card-header">
                    <h6 class="fw-semibold mb-0">Aktivitas Terbaru</h6>
                </div>
                <div class="p-3">
                    @forelse($recentActivities as $act)
                        <div class="d-flex align-items-start gap-2 pb-2 mb-2 border-bottom">
                            <span class="kos-stat-icon icon-soft-{{ $act['tone'] }}" style="width:34px;height:34px;font-size:.9rem;">
                                <i class="bi {{ $act['icon'] }}"></i>
                            </span>
                            <div class="small">
                                <div class="text-dark">{{ $act['text'] }}</div>
                                <div class="text-muted" style="font-size:.72rem;">
                                    {{ \Carbon\Carbon::parse($act['time'])->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small py-3 text-center">Belum ada aktivitas.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="kos-card h-100">
                <div class="kos-card-header">
                    <h6 class="fw-semibold mb-0">Jadwal &amp; Pengingat</h6>
                </div>
                <div class="p-3">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="kos-stat-icon icon-soft-orange" style="width:36px;height:36px;font-size:.95rem;"><i class="bi bi-alarm"></i></span>
                        <div class="small">
                            <div class="fw-semibold text-dark">{{ $dueSoon }} tagihan jatuh tempo</div>
                            <div class="text-muted">dalam 7 hari ke depan</div>
                        </div>
                    </div>
                    <div class="fw-semibold small text-muted text-uppercase mb-2" style="letter-spacing:.04em;">Jatuh tempo terdekat</div>
                    @forelse($dueSoonList as $inv)
                        <div class="d-flex justify-content-between align-items-center small py-1 border-bottom">
                            <span class="text-truncate">{{ $inv->tenant->name ?? '-' }}</span>
                            <span class="text-muted text-nowrap ms-2">{{ optional($inv->due_date)->format('d M') }}</span>
                        </div>
                    @empty
                        <div class="text-muted small py-2">Tidak ada tagihan mendesak.</div>
                    @endforelse
                    @if($pendingPayments > 0)
                        <div class="alert alert-warning border-0 small py-2 mt-3 mb-0">
                            <i class="bi bi-clock-history me-1"></i>{{ $pendingPayments }} pembayaran menunggu verifikasi
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Top Kamar Terisi + Pembayaran Terbaru --}}
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="kos-card h-100">
                <div class="kos-card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0">Top Kamar Terisi</h6>
                    <a href="{{ route('rooms.index') }}" class="small text-decoration-none fw-medium text-kos-primary">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-kos">
                        <thead>
                            <tr>
                                <th class="small text-uppercase text-secondary">Kamar</th>
                                <th class="small text-uppercase text-secondary">Tipe</th>
                                <th class="small text-uppercase text-secondary text-end">Okupansi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topRooms as $room)
                                <tr>
                                    <td class="align-middle fw-medium">{{ $room->room_number }}</td>
                                    <td class="align-middle small text-muted">{{ $room->room_type ?? '-' }}</td>
                                    <td class="align-middle text-end">
                                        <span class="badge badge-soft-success">100%</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">Belum ada kamar terisi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="kos-card h-100">
                <div class="kos-card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0">Pembayaran Terbaru</h6>
                    <a href="{{ route('payments.index') }}" class="small text-decoration-none fw-medium text-kos-primary">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-kos">
                        <thead>
                            <tr>
                                <th class="small text-uppercase text-secondary">No Transaksi</th>
                                <th class="small text-uppercase text-secondary">Penghuni</th>
                                <th class="small text-uppercase text-secondary">Tanggal</th>
                                <th class="small text-uppercase text-secondary">Nominal</th>
                                <th class="small text-uppercase text-secondary">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($latestPayments as $payment)
                                <tr>
                                    <td class="align-middle font-monospace small">{{ $payment->transaction_number }}</td>
                                    <td class="align-middle small">{{ $payment->tenant->name ?? '-' }}</td>
                                    <td class="align-middle small">{{ $payment->payment_date->format('d M Y') }}</td>
                                    <td class="align-middle small fw-medium">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="align-middle small">
                                        @if($payment->status === 'verified')
                                            <span class="badge badge-soft-success">Verified</span>
                                        @elseif($payment->status === 'pending')
                                            <span class="badge badge-soft-warning">Pending</span>
                                        @else
                                            <span class="badge badge-soft-danger">Rejected</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pembayaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const monthLabels = @json($labels6);
        const incomeData = @json($inc6);
        const expenseData = @json($exp6);

        new Chart(document.getElementById('financeChart'), {
            type: 'bar',
            data: {
                labels: monthLabels,
                datasets: [
                    { label: 'Pemasukan', data: incomeData, backgroundColor: '#00a050', borderRadius: 6, maxBarThickness: 28 },
                    { label: 'Pengeluaran', data: expenseData, backgroundColor: '#f09000', borderRadius: 6, maxBarThickness: 28 }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } } }
            }
        });

        const statusCounts = @json($statusCounts);
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Terisi', 'Kosong', 'Maintenance', 'Tidak Aktif'],
                datasets: [{
                    data: [statusCounts.occupied, statusCounts.available, statusCounts.maintenance, statusCounts.inactive],
                    backgroundColor: ['#1050f0', '#00a050', '#f09000', '#8a94a6']
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                cutout: '62%'
            }
        });
    </script>
</x-app-layout>