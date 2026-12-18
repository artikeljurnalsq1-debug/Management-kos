<x-app-layout pageTitle="Laporan Pembayaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Ringkasan Pembayaran</h4>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-start border-4 border-primary shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Total Pembayaran</div>
                    <div class="fs-4 fw-bold text-primary">{{ $totalPayments }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-success shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Terverifikasi</div>
                    <div class="fs-4 fw-bold text-success">{{ $verifiedPayments }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-warning shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Pending</div>
                    <div class="fs-4 fw-bold text-warning">{{ $pendingCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-danger shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Ditolak</div>
                    <div class="fs-4 fw-bold text-danger">{{ $rejectedCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-success shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Tagihan Lunas</div>
                    <div class="fs-4 fw-bold text-success">{{ $paidInvoices }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-warning shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Belum Lunas</div>
                    <div class="fs-4 fw-bold text-warning">{{ $unpaidInvoices }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-start border-4 border-danger shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Terlambat</div>
                    <div class="fs-4 fw-bold text-danger">{{ $overdueInvoices }}</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.payments') }}" class="card card-body shadow-sm mb-3">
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
                    <a href="{{ route('reports.payments') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Daftar Pembayaran</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">No. Transaksi</th>
                            <th class="small text-uppercase text-secondary">Penghuni</th>
                            <th class="small text-uppercase text-secondary">No. Tagihan</th>
                            <th class="small text-uppercase text-secondary">Tanggal</th>
                            <th class="small text-uppercase text-secondary">Jumlah</th>
                            <th class="small text-uppercase text-secondary">Metode</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="align-middle fw-medium">{{ $payment->transaction_number }}</td>
                                <td class="align-middle">{{ $payment->tenant->name ?? '-' }}</td>
                                <td class="align-middle">{{ $payment->invoice->number ?? '-' }}</td>
                                <td class="align-middle">{{ $payment->payment_date->format('d/m/Y') }}</td>
                                <td class="align-middle">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td class="align-middle">{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</td>
                                <td class="align-middle">
                                    @if ($payment->status === 'verified')
                                        <span class="badge bg-success">Terverifikasi</span>
                                    @elseif ($payment->status === 'pending')
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    @elseif ($payment->status === 'rejected')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($payment->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Tidak ada data pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $payments->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
