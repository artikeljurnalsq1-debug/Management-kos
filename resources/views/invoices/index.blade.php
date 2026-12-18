<x-app-layout pageTitle="Daftar Invoice">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Daftar Tagihan</h4>
        @if(auth()->user()->role === 'owner')
            <a href="{{ route('invoices.create') }}" class="btn btn-primary">+ Tambah Tagihan</a>
        @endif
        <a href="{{ route('prepayments.create') }}" class="btn btn-outline-success">
            Bayar Sewa di Muka →
        </a>
    </div>

    <div class="alert alert-info border-0 d-flex gap-2 small mb-3">
        <i class="bi bi-info-circle-fill fs-5 flex-shrink-0"></i>
        <div class="mb-0">
            <strong>Tagihan otomatis.</strong> Setiap tanggal 1 sistem otomatis membuatkan tagihan sewa bulan berjalan
            untuk seluruh penghuni aktif - lengkap dengan <strong>kode unik tagihan</strong> dan jatuh tempo H+7 -
            sehingga penyewa langsung bisa melihat dan membayar tanpa menunggu owner membuat tagihan.
            Penyewa yang sudah membayar sewa di muka (beberapa bulan) <strong>tidak menerima tagihan</strong> selama periode yang dibayarkan.
        </div>
    </div>

    @if(auth()->user()->role === 'tenant' && isset($unpaidCount) && $unpaidCount > 0)
        <div class="alert alert-warning border-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>
                    <strong>Anda wajib membayar sewa kos!</strong><br>
                    Anda memiliki <strong>{{ $unpaidCount }}</strong> tagihan yang belum dibayar. Silakan lakukan pembayaran sekarang melalui menu Pembayaran.
                </div>
            </div>
            <a href="{{ route('payments.create') }}" class="btn btn-warning btn-sm fw-semibold">Bayar Sekarang →</a>
        </div>
    @endif

    <form method="GET" action="{{ route('invoices.index') }}" class="kos-card p-3 mb-3">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor invoice/ nama penghuni..." class="form-control">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
                    <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Sebagian</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Lunas</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Jatuh Tempo</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
                <a href="{{ route('invoices.index') }}" class="text-sm text-muted ms-2">Reset</a>
            </div>
        </div>
    </form>

    <div class="kos-card">
        <div class="p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-kos">
                    <thead>
                        <tr>
                            <th class="small text-uppercase text-secondary">Kode Unik Tagihan</th>
                            <th class="small text-uppercase text-secondary">Penghuni</th>
                            <th class="small text-uppercase text-secondary">Periode</th>
                            <th class="small text-uppercase text-secondary">Nominal</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $invoice)
                            <tr>
                                <td class="align-middle fw-medium">
                                    {{ $invoice->invoice_number }}
                                    <div class="small">
                                        @if(($invoice->source ?? 'manual') === 'auto')
                                            <span class="badge badge-soft-info">Otomatis</span>
                                        @else
                                            <span class="badge badge-soft-secondary">Manual</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="align-middle">{{ $invoice->tenant->name }}</td>
                                <td class="align-middle">{{ $invoice->billing_period }}</td>
                                <td class="align-middle">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    @if($invoice->status === 'paid')
                                        <span class="badge badge-soft-success">Lunas</span>
                                    @elseif($invoice->status === 'unpaid')
                                        <span class="badge badge-soft-warning">Belum Bayar</span>
                                    @elseif($invoice->status === 'partial')
                                        <span class="badge badge-soft-info">Sebagian</span>
                                    @elseif($invoice->status === 'overdue')
                                        <span class="badge badge-soft-danger">Jatuh Tempo</span>
                                    @else
                                        <span class="badge badge-soft-secondary">Dibatalkan</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <a href="{{ route('invoices.show', $invoice->id) }}" class="btn btn-link btn-sm text-primary p-0 me-2 text-decoration-none">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada data invoice.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $invoices->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
