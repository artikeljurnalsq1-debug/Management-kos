<x-app-layout pageTitle="Tanggal Sistem">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Tanggal Sistem (Uji Coba)</h4>
            <p class="text-muted mb-0 small">
                Ubah tanggal yang dipakai seluruh aplikasi untuk menguji alur jatuh tempo pembayaran.
            </p>
        </div>
    </div>

    <div class="alert alert-info border-start border-4 border-info pb-0 mb-3">
        <p class="mb-2">
            <strong>Cara uji jatuh tempo:</strong> atur tanggal melewati <code>Jatuh Tempo</code> tagihan
            (mis. tagihan terbit 1 Oktober jatuh tempo 8 Oktober &rarr; atur tanggal 9 Oktober atau lebih).
            Status tagihan yang belum lunas otomatis berubah menjadi <strong>Jatuh Tempo</strong>.
        </p>
        <p class="mb-2">Mundurkan tanggal / kembalikan ke waktu nyata untuk memulihkan status <strong>Belum Bayar</strong> (selama belum ada pembayaran terverifikasi).</p>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Tanggal yang Berlaku Sekarang</h6>

                    <div class="text-center py-2">
                        <div class="display-6 fw-bold text-primary mb-1">{{ $systemNow->translatedFormat('d F Y') }}</div>
                        <div class="small text-muted">{{ $systemNow->translatedFormat('l') }}</div>
                        @if($simulated)
                            <span class="badge bg-warning text-dark mt-2">Mode Uji Aktif</span>
                        @else
                            <span class="badge bg-success mt-2">Waktu Nyata</span>
                        @endif
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Waktu nyata server</span>
                        <span class="fw-medium">{{ $realNow->translatedFormat('d F Y H:i') }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mt-1">
                        <span class="text-muted">Tagihan terlewat jatuh tempo</span>
                        <span class="fw-medium">{{ $pastDue }} tagihan</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Atur Tanggal Baru</h6>
                    <form action="{{ route('system-date.update') }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-6">
                            <label for="date" class="form-label small">Pilih tanggal</label>
                            <input type="date" name="date" id="date" value="{{ $systemNow->format('Y-m-d') }}"
                                min="2020-01-01" max="2035-12-31"
                                class="form-control @error('date') is-invalid @enderror">
                            @error('date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary w-100">Terapkan Tanggal</button>
                        </div>
                    </form>

                    <div class="border-top mt-3 pt-3">
                        <label class="small text-muted d-block mb-2">Lompat cepat (dari tanggal yang berlaku)</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach([1 => '+1 hari', 7 => '+7 hari', 14 => '+14 hari', 30 => '+30 hari', 90 => '+90 hari', -7 => '-7 hari'] as $days => $label)
                                <form action="{{ route('system-date.update') }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="preset" value="{{ $days }}">
                                    <button class="btn btn-sm {{ $days < 0 ? 'btn-outline-secondary' : 'btn-outline-primary' }}">{{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-2">Kembalikan ke Waktu Nyata</h6>
                    <p class="text-muted small mb-2">
                        Hapus tanggal simulasi; seluruh aplikasi kembali memakai tanggal server &amp; status tagihan disinkronkan ulang.
                    </p>
                    <form action="{{ route('system-date.destroy') }}" method="POST"
                        onsubmit="return confirm('Kembalikan tanggal sistem ke waktu nyata?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-danger {{ $simulated ? '' : 'disabled' }}">Kembalikan ke Waktu Nyata</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>