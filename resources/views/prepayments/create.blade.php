<x-app-layout pageTitle="Bayar Sewa di Muka">
    @php $isTenant = auth()->user()->role === 'tenant'; @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Bayar Sewa di Muka</h4>
        <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Tagihan</a>
    </div>

    <div class="alert alert-success border-start border-4 border-success py-2 small">
        <strong>Kredit sewa di muka.</strong> Bayar sewa untuk {{ max(1, (int)old('months', 3)) }} bulan sekaligus.
        Selama periode yang dibayarkan, sistem <strong>tidak menerbitkan tagihan</strong> kepada penyewa, dan tagihan
        periode yang sama yang sudah terbit otomatis ditandai <strong>Lunas</strong> (pembayaran tercatat sebagai
        pembayaran kredit sewa).
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('prepayments.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="rental_id" class="form-label">Penyewa / Sewa <span class="text-danger">*</span></label>
                        <select name="rental_id" id="rental_id" class="form-select @error('rental_id') is-invalid @enderror" required>
                            <option value="">Pilih penyewa yang akan dibayarkan di muka</option>
                            @foreach($rentals as $rental)
                                <option
                                    value="{{ $rental->id }}"
                                    data-price="{{ $rental->rent_price }}"
                                    data-covered="{{ $rental->paid_through }}"
                                    @selected(old('rental_id') == $rental->id)
                                >
                                    {{ $rental->room->kos->name ?? 'Kos' }} — Kamar {{ $rental->room->room_number }} — {{ $rental->tenant->name }}
                                    @if($rental->paid_through)
                                        (terbayar sampai {{ $rental->paid_through }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('rental_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-5">
                        <label for="months" class="form-label">Jumlah Bulan <span class="text-danger">*</span></label>
                        <select name="months" id="months" class="form-select @error('months') is-invalid @enderror" required>
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" @selected(old('months', 3) == $i)>{{ $i }} bulan</option>
                            @endfor
                        </select>
                        @error('months')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small">Harga sewa</div>
                        <div class="fw-semibold" id="lbl-price">—</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Total yang dibayar</div>
                        <div class="fw-bold text-success fs-5" id="lbl-total">—</div>
                    </div>

                    <div class="col-12">
                        <label for="note" class="form-label">Catatan</label>
                        <textarea name="note" id="note" rows="2" class="form-control @error('note') is-invalid @enderror" placeholder="Opsional, mis. nominal kredit, metode bayar, dll.">{{ old('note') }}</textarea>
                        @error('note')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-success">Catat Pembayaran Sewa di Muka</button>
                    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    @if($history->isNotEmpty())
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Riwayat Pembayaran Sewa di Muka</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Penyewa</th>
                            <th class="small text-uppercase text-secondary">Periode Di Muka</th>
                            <th class="small text-uppercase text-secondary">Bulan</th>
                            <th class="small text-uppercase text-secondary">Nominal</th>
                            <th class="small text-uppercase text-secondary">Pencatat</th>
                            <th class="small text-uppercase text-secondary">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($history as $prepay)
                            <tr>
                                <td>
                                    {{ $prepay->rental->tenant->name ?? '—' }}
                                    <div class="small text-muted">
                                        {{ $prepay->rental->room->kos->name ?? 'Kos' }} — Kamar {{ $prepay->rental->room->room_number ?? '—' }}
                                    </div>
                                </td>
                                <td>{{ $prepay->period_from }} s.d. {{ $prepay->period_through }}</td>
                                <td>{{ $prepay->months }} bln</td>
                                <td>Rp {{ number_format($prepay->amount, 0, ',', '.') }}</td>
                                <td>{{ optional($prepay->recorder)->name ?? 'Sistem' }}</td>
                                <td class="small text-muted">{{ $prepay->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <script>
        const rentalSelect = document.getElementById('rental_id');
        const monthsSelect = document.getElementById('months');
        const lblPrice = document.getElementById('lbl-price');
        const lblTotal = document.getElementById('lbl-total');

        function fmt(n) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));
        }

        function refresh() {
            const opt = rentalSelect.selectedOptions[0];
            if (!opt || !opt.value) {
                lblPrice.textContent = '—';
                lblTotal.textContent = '—';
                return;
            }
            const price = parseFloat(opt.dataset.price || 0);
            const months = parseInt(monthsSelect.value, 10);
            lblPrice.textContent = fmt(price) + ' / bulan';
            lblTotal.textContent = fmt(price * months);
        }

        rentalSelect.addEventListener('change', refresh);
        monthsSelect.addEventListener('change', refresh);
        refresh();

        if (rentalSelect.options.length === 1 && rentalSelect.options[0].value === '') {
            const empty = document.querySelector('.alert-success');
            const form = document.querySelector('form');
            if (form) form.style.display = 'none';
            if (empty) {
                empty.className = 'alert alert-warning border-start border-4 border-warning py-2 small';
                empty.innerHTML = '<strong>Belum ada sewa aktif</strong> yang bisa dibayarkan di muka.';
            }
        }
    </script>
</x-app-layout>