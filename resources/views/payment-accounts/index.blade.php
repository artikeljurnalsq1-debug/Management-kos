<x-app-layout pageTitle="Nomor Pembayaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Nomor Pembayaran</h4>
            <p class="text-muted small mb-0">Rekening bank & QRIS milik pemilik kos — ditampilkan kepada penyewa saat memilih metode pembayaran.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('payment-accounts.create') }}">Tambah Nomor Pembayaran</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Metode</th>
                            <th class="small text-uppercase text-secondary">Bank</th>
                            <th class="small text-uppercase text-secondary">Atas Nama</th>
                            <th class="small text-uppercase text-secondary">Nomor / QRIS</th>
                            <th class="small text-uppercase text-secondary">Keterangan</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $account)
                            <tr>
                                <td class="align-middle">
                                    @if($account->method === 'bank_transfer')
                                        <span class="badge bg-primary">Transfer Bank</span>
                                    @else
                                        <span class="badge bg-success">QRIS</span>
                                    @endif
                                </td>
                                <td class="align-middle">{{ $account->bank_name ?? '-' }}</td>
                                <td class="align-middle">{{ $account->account_name ?? '-' }}</td>
                                <td class="align-middle">
                                    @if($account->method === 'bank_transfer')
                                        <span class="fw-semibold">{{ $account->account_number ?? '-' }}</span>
                                    @else
                                        @if($account->qr_barcode)
                                            <img src="{{ asset('storage/' . $account->qr_barcode) }}" alt="QRIS" class="rounded border" style="max-width: 64px; max-height: 64px;">
                                        @else
                                            <span class="text-muted">Belum ada foto QRIS</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="align-middle text-muted">{{ $account->description ?? '-' }}</td>
                                <td class="align-middle">
                                    @if($account->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="align-middle text-end text-nowrap">
                                    <a href="{{ route('payment-accounts.edit', $account->id) }}" class="btn btn-link btn-sm text-info p-0 me-2 text-decoration-none">Edit</a>
                                    <form method="POST" action="{{ route('payment-accounts.destroy', $account->id) }}" class="d-inline" onsubmit="return confirm('Hapus nomor pembayaran ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada nomor pembayaran. Tambahkan rekening bank atau QRIS milik pemilik kos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>