<x-app-layout pageTitle="Detail Invoice">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Invoice</h4>
        <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Informasi Invoice</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Kode Unik Tagihan</div>
                            <div class="fw-semibold text-primary">{{ $invoice->invoice_number }}</div>
                            <div class="small text-muted">
                                @if(($invoice->source ?? 'manual') === 'auto')
                                    <span class="badge bg-info-subtle text-info">Otomatis</span> dibuat sistem awal bulan
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Manual</span> dibuat owner
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Penghuni</div>
                            <div class="fw-medium">{{ $invoice->rental->tenant->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Kamar</div>
                            <div class="fw-medium">{{ $invoice->rental->room->room_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Periode</div>
                            <div class="fw-medium">{{ $invoice->billing_period }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Tanggal Terbit</div>
                            <div class="fw-medium">{{ $invoice->issue_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Jatuh Tempo</div>
                            <div class="fw-medium">{{ $invoice->due_date->format('d M Y') }}</div>
                        </div>
                        @if($invoice->rental->paid_through)
                            <div class="col-md-6">
                                <div class="text-muted small">Kredit Sewa (Di Muka)</div>
                                <div class="fw-medium text-success">Terbayar sampai {{ $invoice->rental->paid_through }} <span class="badge bg-success-subtle text-success ms-1">aktif</span></div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Ringkasan Pembayaran</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Nominal</div>
                            <div class="fw-medium">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Denda</div>
                            <div class="fw-medium">Rp {{ number_format($invoice->late_fee, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Total Tagihan</div>
                            <div class="fw-bold">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Sudah Dibayar</div>
                            <div class="fw-medium text-success">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Sisa Bayar</div>
                            <div class="fw-medium text-danger">Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Status</div>
                            <div>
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
                            </div>
                        </div>
                    </div>

                    <hr>

                    @if(auth()->user()->role === 'owner')
                        <form action="{{ route('invoices.status', $invoice->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <label for="status" class="form-label">Update Status</label>
                            <div class="d-flex align-items-center gap-2">
                                <select name="status" id="status" class="form-select flex-grow-1">
                                    <option value="unpaid" {{ $invoice->status === 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
                                    <option value="partial" {{ $invoice->status === 'partial' ? 'selected' : '' }}>Sebagian</option>
                                    <option value="paid" {{ $invoice->status === 'paid' ? 'selected' : '' }}>Lunas</option>
                                    <option value="overdue" {{ $invoice->status === 'overdue' ? 'selected' : '' }}>Jatuh Tempo</option>
                                    <option value="cancelled" {{ $invoice->status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                            </div>
                        </form>
                    @else
                        @if(in_array($invoice->status, ['unpaid', 'partial', 'overdue']))
                            <div class="alert alert-warning border-start border-4 border-warning mb-3 py-2">
                                <div class="fw-semibold">Anda belum melunasi tagihan ini.</div>
                                <div class="small">Klik tombol di bawah untuk langsung membayar melalui menu Pembayaran.</div>
                            </div>
                            <a href="{{ route('payments.create', ['invoice_id' => $invoice->id]) }}" class="btn btn-warning w-100 fw-semibold">Bayar Tagihan Ini →</a>
                        @else
                            <div class="alert alert-success border-start border-4 border-success mb-0 py-2">
                                <div class="fw-semibold">Tagihan ini sudah lunas.</div>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Riwayat Pembayaran</h6>
            @if($invoice->payments->isEmpty())
                <p class="text-muted">Belum ada pembayaran.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="small text-uppercase text-secondary">No Transaksi</th>
                                <th class="small text-uppercase text-secondary">Tanggal</th>
                                <th class="small text-uppercase text-secondary">Nominal</th>
                                <th class="small text-uppercase text-secondary">Metode</th>
                                <th class="small text-uppercase text-secondary">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->payments as $payment)
                                <tr>
                                    <td class="align-middle">
                                        <a href="{{ route('payments.show', $payment->id) }}" class="text-decoration-none">{{ $payment->transaction_number }}</a>
                                    </td>
                                    <td class="align-middle">{{ $payment->payment_date->format('d M Y') }}</td>
                                    <td class="align-middle">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="align-middle">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                                    <td class="align-middle">
                                        @if($payment->status === 'verified')
                                            <span class="badge bg-success">Terverifikasi</span>
                                        @elseif($payment->status === 'pending')
                                            <span class="badge bg-warning text-dark">Menunggu</span>
                                        @else
                                            <span class="badge bg-danger">Ditolak</span>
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
