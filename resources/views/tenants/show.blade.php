<x-app-layout pageTitle="Detail Penghuni">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Penghuni</h4>
        <div class="d-flex gap-2">
            <a href="{{ route('tenants.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
            @if(in_array(auth()->user()->role, ['owner', 'admin']) || $tenant->user_id === auth()->id())
                <a href="{{ route('tenants.edit', $tenant->id) }}" class="btn btn-primary btn-sm">Edit</a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-semibold text-dark mb-3">Informasi Penghuni</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Nama</div>
                            <div class="fw-medium">{{ $tenant->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Kos</div>
                            <div class="fw-medium">
                                @if($tenant->kos_id)
                                    {{ $tenant->kos?->name ?? '-' }}
                                @else
                                    <span class="text-muted">Belum ditentukan</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">No. Kartu Tanda Penduduk (KTP)</div>
                            <div class="fw-medium">{{ $tenant->identity_number ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Tanggal Lahir</div>
                            <div class="fw-medium">{{ $tenant->birth_date ? $tenant->birth_date->format('d/m/Y') : '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Telepon</div>
                            <div class="fw-medium">{{ $tenant->phone ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Email</div>
                            <div class="fw-medium">{{ $tenant->email ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Jenis Kelamin</div>
                            <div class="fw-medium">{{ $tenant->gender ? ucfirst($tenant->gender) : '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Status</div>
                            <div>
                                @if($tenant->status === 'active')
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted small">Alamat</div>
                            <div class="fw-medium">{{ $tenant->address ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-semibold text-dark mb-3">Dokumen</h6>
                    <div class="d-flex flex-column gap-3">
                        <div>
                            <div class="text-muted small mb-1">Foto Penyewa</div>
                            @if($tenant->photo)
                                <img src="{{ asset('storage/' . $tenant->photo) }}" alt="Foto {{ $tenant->name }}" class="img-fluid rounded" style="max-height: 160px; object-fit: cover;">
                            @else
                                <div class="d-flex align-items-center justify-content-center bg-light rounded" style="height: 80px;">
                                    <span class="text-muted small">Tidak ada foto</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="text-muted small mb-1">Foto Identitas Penyewa</div>
                            @if($tenant->photo_identity)
                                <img src="{{ asset('storage/' . $tenant->photo_identity) }}" alt="Foto Identitas" class="img-fluid rounded" style="max-height: 160px; object-fit: cover;">
                            @else
                                <div class="d-flex align-items-center justify-content-center bg-light rounded" style="height: 80px;">
                                    <span class="text-muted small">Tidak ada foto</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="text-muted small mb-1">Foto Kartu Tanda Penduduk (KTP)</div>
                            @if($tenant->photo_ktp)
                                <img src="{{ asset('storage/' . $tenant->photo_ktp) }}" alt="Foto KTP" class="img-fluid rounded" style="max-height: 160px; object-fit: cover;">
                            @else
                                <div class="d-flex align-items-center justify-content-center bg-light rounded" style="height: 80px;">
                                    <span class="text-muted small">Tidak ada foto</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h6 class="fw-semibold text-dark mb-3">Riwayat Sewa</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Kamar</th>
                            <th class="small text-uppercase text-secondary">Tanggal Mulai</th>
                            <th class="small text-uppercase text-secondary">Tanggal Selesai</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tenant->rentals as $rental)
                            <tr>
                                <td class="align-middle fw-medium">{{ $rental->room->room_number }}</td>
                                <td class="align-middle">{{ $rental->start_date->format('d M Y') }}</td>
                                <td class="align-middle">{{ $rental->end_date ? $rental->end_date->format('d M Y') : '-' }}</td>
                                <td class="align-middle">
                                    @if($rental->status === 'active')
                                        <span class="badge bg-primary">Aktif</span>
                                    @elseif($rental->status === 'completed')
                                        <span class="badge bg-success">Selesai</span>
                                    @else
                                        <span class="badge bg-secondary">Dibatalkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat sewa</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold text-dark mb-3">Riwayat Pembayaran</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">No Invoice</th>
                            <th class="small text-uppercase text-secondary">No Transaksi</th>
                            <th class="small text-uppercase text-secondary">Tanggal</th>
                            <th class="small text-uppercase text-secondary">Jumlah</th>
                            <th class="small text-uppercase text-secondary">Metode</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tenant->payments as $payment)
                            <tr>
                                <td class="align-middle">{{ $payment->invoice->invoice_number ?? '-' }}</td>
                                <td class="align-middle fw-medium">{{ $payment->transaction_number }}</td>
                                <td class="align-middle">{{ $payment->payment_date->format('d M Y') }}</td>
                                <td class="align-middle">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td class="align-middle">{{ $payment->payment_method }}</td>
                                <td class="align-middle">
                                    @if($payment->status === 'paid')
                                        <span class="badge bg-success">Lunas</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    @else
                                        <span class="badge bg-danger">Gagal</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat pembayaran</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
