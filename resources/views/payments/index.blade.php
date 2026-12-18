<x-app-layout pageTitle="Daftar Pembayaran">
    @php $isTenant = auth()->user()->role === 'tenant'; @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Daftar Pembayaran</h4>
        @if(in_array(auth()->user()->role, ['owner', 'admin']))
            <a href="{{ route('payments.create') }}" class="btn btn-primary">+ Tambah Pembayaran</a>
        @endif
    </div>

    @if($isTenant)
        <div class="kos-card p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="kos-stat-icon {{ $outstanding['count'] > 0 ? 'icon-soft-red' : 'icon-soft-green' }}">
                        <i class="bi {{ $outstanding['count'] > 0 ? 'bi-exclamation-octagon' : 'bi-check-circle' }}"></i>
                    </span>
                    <div>
                        <h6 class="mb-1 fw-bold text-dark">Tagihan yang Harus Anda Bayar</h6>
                        @if($outstanding['count'] > 0)
                            <div class="small text-muted">
                                {{ $outstanding['count'] }} tagihan belum dibayar &middot; Total:
                                <span class="fw-bold {{ $outstanding['count'] > 0 ? 'text-danger' : 'text-success' }}">
                                    Rp {{ number_format($outstanding['total'], 0, ',', '.') }}
                                </span>
                            </div>
                        @else
                            <div class="small text-muted">Tidak ada tagihan yang perlu Anda bayar saat ini.</div>
                        @endif
                    </div>
                </div>
                @if($outstanding['count'] > 0)
                    <a href="{{ route('payments.create') }}" class="btn btn-primary">Bayar Sekarang</a>
                @endif
            </div>
    @endif

    <form method="GET" action="{{ route('payments.index') }}" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no transaksi/ nama penghuni..." class="form-control">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="verified" {{ request('status') === 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
                <a href="{{ route('payments.index') }}" class="text-sm text-muted ms-2">Reset</a>
            </div>
        </div>
    </form>

    <div class="kos-card">
        <div class="p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-kos">
                    <thead>
                        <tr>
                            <th class="small text-uppercase text-secondary">No Transaksi</th>
                            <th class="small text-uppercase text-secondary">Penghuni</th>
                            <th class="small text-uppercase text-secondary">Invoice</th>
                            <th class="small text-uppercase text-secondary">Tanggal</th>
                            <th class="small text-uppercase text-secondary">Nominal</th>
                            <th class="small text-uppercase text-secondary">Metode</th>
                            <th class="small text-uppercase text-secondary">Tujuan</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td class="align-middle fw-medium">{{ $payment->transaction_number }}</td>
                                <td class="align-middle">{{ $payment->tenant->name }}</td>
                                <td class="align-middle">{{ $payment->invoice->invoice_number }}</td>
                                <td class="align-middle">{{ $payment->payment_date->format('d M Y') }}</td>
                                <td class="align-middle">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td class="align-middle">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                                <td class="align-middle">
                                    @if($payment->account)
                                        <span class="small">{{ $payment->account->label() }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if($payment->status === 'verified')
                                        <span class="badge badge-soft-success">Terverifikasi</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="badge badge-soft-warning">Menunggu</span>
                                    @else
                                        <span class="badge badge-soft-danger">Ditolak</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <a href="{{ route('payments.show', $payment->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Tidak ada data pembayaran.</td>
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
