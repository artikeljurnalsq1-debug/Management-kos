<x-app-layout pageTitle="Detail Pemasukan">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Detail Pemasukan</h4>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('incomes.index') }}">&larr; Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-muted small">Tanggal</div>
                    <div class="fw-medium">{{ $income->date->format('d M Y') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Kategori</div>
                    <div class="fw-medium">
                        @switch($income->category)
                            @case('rent')
                                <span class="badge bg-primary">Sewa</span>
                                @break
                            @case('deposit')
                                <span class="badge bg-info text-dark">Deposit</span>
                                @break
                            @case('late_fee')
                                <span class="badge bg-warning text-dark">Denda</span>
                                @break
                            @case('laundry')
                                <span class="badge bg-secondary">Laundry</span>
                                @break
                            @case('parking')
                                <span class="badge bg-secondary">Parkir</span>
                                @break
                            @default
                                <span class="badge bg-secondary">Lainnya</span>
                        @endswitch
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Deskripsi</div>
                    <div class="fw-medium">{{ $income->description ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Referensi</div>
                    <div class="fw-medium">{{ $income->reference ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Nominal</div>
                    <div class="fw-bold text-success fs-5">Rp {{ number_format($income->amount, 0, ',', '.') }}</div>
                </div>
                @if($income->notes)
                    <div class="col-md-6">
                        <div class="text-muted small">Catatan</div>
                        <div class="fw-medium">{{ $income->notes }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
