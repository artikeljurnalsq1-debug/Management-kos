<x-app-layout pageTitle="Detail Sewa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Sewa</h4>
        <div class="d-flex gap-2">
            <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
            @if(auth()->user()->role === 'owner')
                <a href="{{ route('rentals.edit', $rental->id) }}" class="btn btn-warning btn-sm">Edit</a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Informasi Sewa</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Kamar</div>
                            <div class="fw-medium">{{ $rental->room->room_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Kos</div>
                            <div class="fw-medium">
                                @if($rental->kos_id)
                                    {{ $rental->room?->kos?->name ?? '-' }}
                                @else
                                    <span class="text-muted">Belum ditentukan</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Penghuni</div>
                            <div class="fw-medium">{{ $rental->tenant->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Tanggal Mulai</div>
                            <div class="fw-medium">{{ $rental->start_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Tanggal Selesai</div>
                            <div class="fw-medium">{{ $rental->end_date ? $rental->end_date->format('d M Y') : '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Harga Sewa</div>
                            <div class="fw-medium">Rp {{ number_format($rental->rent_price, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Deposit</div>
                            <div class="fw-medium">Rp {{ number_format($rental->deposit, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Status</div>
                            <div>
                                @if($rental->status === 'active')
                                    <span class="badge bg-success">Aktif</span>
                                @elseif($rental->status === 'completed')
                                    <span class="badge bg-secondary">Selesai</span>
                                @else
                                    <span class="badge bg-secondary">Dibatalkan</span>
                                @endif
                            </div>
                        </div>
                        @if($rental->notes)
                            <div class="col-12">
                                <div class="text-muted small">Catatan</div>
                                <div class="fw-medium">{{ $rental->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Informasi Penghuni</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Nama</div>
                            <div class="fw-medium">{{ $rental->tenant->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Telepon</div>
                            <div class="fw-medium">{{ $rental->tenant->phone ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Email</div>
                            <div class="fw-medium">{{ $rental->tenant->email ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Riwayat Tagihan</h6>
            @if($rental->invoices->isEmpty())
                <p class="text-muted">Belum ada tagihan.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="small text-uppercase text-secondary">No Invoice</th>
                                <th class="small text-uppercase text-secondary">Periode</th>
                                <th class="small text-uppercase text-secondary">Nominal</th>
                                <th class="small text-uppercase text-secondary">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rental->invoices as $invoice)
                                <tr>
                                    <td class="align-middle">
                                        <a href="{{ route('invoices.show', $invoice->id) }}" class="text-decoration-none">{{ $invoice->invoice_number }}</a>
                                    </td>
                                    <td class="align-middle">{{ $invoice->billing_period }}</td>
                                    <td class="align-middle">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                                    <td class="align-middle">
                                        @if($invoice->status === 'paid')
                                            <span class="badge bg-success">Lunas</span>
                                        @elseif($invoice->status === 'unpaid')
                                            <span class="badge bg-warning text-dark">Belum Bayar</span>
                                        @elseif($invoice->status === 'partial')
                                            <span class="badge bg-info text-dark">Sebagian</span>
                                        @elseif($invoice->status === 'overdue')
                                            <span class="badge bg-danger">Jatuh Tempo</span>
                                        @else
                                            <span class="badge bg-secondary">Dibatalkan</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
