<x-app-layout pageTitle="Detail Pembayaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Pembayaran</h4>
        <div class="d-flex gap-2">
            @if(auth()->user()->role === 'owner')
                <a href="{{ route('payments.edit', $payment->id) }}" class="btn btn-outline-info btn-sm">Lengkapi Data</a>
            @endif
            <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Informasi Pembayaran</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">No Transaksi</div>
                            <div class="fw-medium">{{ $payment->transaction_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Tanggal</div>
                            <div class="fw-medium">{{ $payment->payment_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Nominal</div>
                            <div class="fw-medium">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Metode</div>
                            <div class="fw-medium">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</div>
                        </div>
                        @if($payment->payment_method === 'bank_transfer')
                            <div class="col-md-6">
                                <div class="text-muted small">Kode Unik No. Rekening</div>
                                <div class="fw-medium">{{ $payment->unique_code ?? '-' }}</div>
                            </div>
                        @endif
                        @if($payment->qr_barcode)
                            <div class="col-12">
                                <div class="text-muted small">Foto Barcode QRIS</div>
                                <div>
                                    <img src="{{ asset('storage/' . $payment->qr_barcode) }}" alt="QRIS Barcode" class="rounded border" style="max-width: 200px; max-height: 200px;">
                                </div>
                            </div>
                        @endif
                        <div class="col-md-6">
                            <div class="text-muted small">Status</div>
                            <div>
                                @if($payment->status === 'verified')
                                    <span class="badge bg-success">Terverifikasi</span>
                                @elseif($payment->status === 'pending')
                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                @else
                                    <span class="badge bg-danger">Ditolak</span>
                                @endif
                            </div>
                        </div>
                        @if($payment->account)
                            <div class="col-md-6">
                                <div class="text-muted small">Tujuan Pembayaran</div>
                                <div class="fw-medium">{{ $payment->account->label() }}</div>
                            </div>
                        @endif
                        @if($payment->notes)
                            <div class="col-12">
                                <div class="text-muted small">Catatan</div>
                                <div class="fw-medium">{{ $payment->notes }}</div>
                            </div>
                        @endif
                        @if($payment->proof)
                            <div class="col-12">
                                <div class="text-muted small">Bukti</div>
                                <div>
                                    <a href="{{ Storage::url($payment->proof) }}" target="_blank" class="text-decoration-none">Lihat Bukti</a>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if($payment->status === 'pending' && auth()->user()->role === 'owner')
                        <hr>
                        <div class="d-flex gap-2">
                            <a href="{{ route('payments.verify', $payment->id) }}" class="btn btn-success btn-sm">Verifikasi</a>
                            <a href="{{ route('payments.reject', $payment->id) }}" class="btn btn-danger btn-sm">Tolak</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Informasi Invoice</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">No Invoice</div>
                            <div>
                                <a href="{{ route('invoices.show', $payment->invoice->id) }}" class="text-decoration-none fw-medium">{{ $payment->invoice->invoice_number }}</a>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Penghuni</div>
                            <div class="fw-medium">{{ $payment->invoice->tenant->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Kamar</div>
                            <div class="fw-medium">{{ $payment->invoice->rental->room->room_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Periode</div>
                            <div class="fw-medium">{{ $payment->invoice->billing_period }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Total Tagihan</div>
                            <div class="fw-bold">Rp {{ number_format($payment->invoice->total_amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Sudah Dibayar</div>
                            <div class="fw-medium text-success">Rp {{ number_format($payment->invoice->paid_amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Sisa Bayar</div>
                            <div class="fw-medium text-danger">Rp {{ number_format($payment->invoice->total_amount - $payment->invoice->paid_amount, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
