<x-app-layout pageTitle="Detail Pengeluaran">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Pengeluaran</h4>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('expenses.index') }}">&larr; Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-muted small">Tanggal</div>
                    <div class="fw-medium">{{ $expense->date->format('d M Y') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Kategori</div>
                    <div class="fw-medium">
                        @switch($expense->category)
                            @case('electricity')
                                <span class="badge bg-warning text-dark">Listrik</span>
                                @break
                            @case('water')
                                <span class="badge bg-info text-dark">Air</span>
                                @break
                            @case('internet')
                                <span class="badge bg-info text-dark">Internet</span>
                                @break
                            @case('cleaning')
                                <span class="badge bg-secondary">Kebersihan</span>
                                @break
                            @case('maintenance')
                                <span class="badge bg-warning text-dark">Perawatan</span>
                                @break
                            @case('salary')
                                <span class="badge bg-primary">Gaji</span>
                                @break
                            @case('security')
                                <span class="badge bg-secondary">Keamanan</span>
                                @break
                            @case('tax')
                                <span class="badge bg-secondary">Pajak</span>
                                @break
                            @case('equipment')
                                <span class="badge bg-info text-dark">Peralatan</span>
                                @break
                            @default
                                <span class="badge bg-secondary">Lainnya</span>
                        @endswitch
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Deskripsi</div>
                    <div class="fw-medium">{{ $expense->description ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Vendor</div>
                    <div class="fw-medium">{{ $expense->vendor ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Nominal</div>
                    <div class="fw-bold text-danger fs-5">Rp {{ number_format($expense->amount, 0, ',', '.') }}</div>
                </div>
                @if($expense->notes)
                    <div class="col-md-6">
                        <div class="text-muted small">Catatan</div>
                        <div class="fw-medium">{{ $expense->notes }}</div>
                    </div>
                @endif
            </div>

            @if($expense->receipt)
                <hr>
                <div>
                    <h6 class="fw-semibold">Bukti/ Kwitansi</h6>
                    @if(str_contains($expense->receipt, '.pdf'))
                        <a href="{{ Storage::url($expense->receipt) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                            Lihat PDF
                        </a>
                    @else
                        <img src="{{ Storage::url($expense->receipt) }}" alt="Bukti Pengeluaran" class="img-fluid rounded" style="max-width: 500px;">
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
