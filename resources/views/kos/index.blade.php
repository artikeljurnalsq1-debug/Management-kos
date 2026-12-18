<x-app-layout pageTitle="Kos Saya">
    @php $activeId = \App\Support\KosContext::id(); @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Kos Saya</h4>
            <p class="text-muted small mb-0">Kelola lebih dari satu kos. Data kamar, penghuni, keuangan, dan laporan otomatis mengikuti kos yang aktif.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('kos.create') }}">Tambah Kos</a>
    </div>

    <div class="row g-3">
        @forelse($kosList as $kos)
            @php
                $isActive = (int) $kos->id === (int) $activeId;
                $roomCount = $kos->rooms()->withoutGlobalScope('belongs_to_kos')->count();
                $tenantCount = $kos->tenants()->withoutGlobalScope('belongs_to_kos')->count();
                $rentalCount = $kos->rentals()->withoutGlobalScope('belongs_to_kos')->count();
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card shadow-sm h-100 {{ $isActive ? 'border-primary border-2' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold mb-0 text-dark">{{ $kos->name }}</h5>
                            @if($isActive)
                                <span class="badge bg-primary">Aktif</span>
                            @elseif(!$kos->is_active)
                                <span class="badge bg-secondary">Nonaktif</span>
                            @endif
                        </div>
                        <p class="text-muted small mb-2">
                            {{ $kos->address ?: 'Alamat belum diisi' }}
                            @if($kos->phone)
                                <br>{{ $kos->phone }}
                            @endif
                        </p>
                        <div class="d-flex gap-3 small text-secondary mb-3">
                            <span><strong>{{ $roomCount }}</strong> kamar</span>
                            <span><strong>{{ $tenantCount }}</strong> penghuni</span>
                            <span><strong>{{ $rentalCount }}</strong> sewa</span>
                        </div>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            @if($isActive)
                                <button type="button" class="btn btn-sm btn-primary" disabled>Sedang Dipakai</button>
                            @else
                                <form method="POST" action="{{ route('kos.switch', $kos->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">Pakai Kos Ini</button>
                                </form>
                            @endif
                            <a href="{{ route('kos.edit', $kos->id) }}" class="btn btn-sm btn-outline-info">Edit</a>
                            @if(!$isActive)
                                <form method="POST" action="{{ route('kos.destroy', $kos->id) }}" onsubmit="return confirm('Hapus kos ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body text-center text-muted py-5">
                        Anda belum memiliki kos. Klik <strong>Tambah Kos</strong> untuk membuat kos pertama Anda.
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</x-app-layout>
