<x-app-layout pageTitle="Tambah Sewa">
    @php $isTenant = auth()->user()->role === 'tenant'; @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Tambah Sewa</h4>
        <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('rentals.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    @if($isTenant)
                        <div class="col-md-6">
                            <label for="kos_id" class="form-label">Pilih Kos <span class="text-danger">*</span></label>
                            <select name="kos_id" id="kos_id" class="form-select @error('kos_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Kos --</option>
                                @forelse($kosOptions ?? [] as $kos)
                                    <option value="{{ $kos->id }}" @selected((int) old('kos_id', $selectedKosId ?? null) === (int) $kos->id)>
                                        {{ $kos->name }}{{ ($kos->available_rooms_count ?? 0) > 0 ? ' â€” ' . $kos->available_rooms_count . ' kamar tersedia' : ' â€” kamar sedang penuh' }}
                                    </option>
                                @empty
                                    <option value="" disabled>Belum ada kos yang bisa dipilih. Hubungi pengelola.</option>
                                @endforelse
                            </select>
                            <div class="form-text">Pilih kos tempat Anda akan menyewa. Daftar kamar akan mengikuti kos yang dipilih.</div>
                            @error('kos_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="col-md-6">
                        <label for="tenant_id" class="form-label">Penghuni <span class="text-danger">*</span></label>
                        @if(auth()->user()->role === 'tenant')
                            <input type="text" class="form-control" value="{{ $tenants->first()?->name ?? '-' }}" disabled>
                            <input type="hidden" name="tenant_id" value="{{ $tenants->first()?->id }}">
                        @else
                            <select name="tenant_id" id="tenant_id" class="form-select @error('tenant_id') is-invalid @enderror" required>
                                <option value="">Pilih Penghuni</option>
                                @foreach($tenants as $tenant)
                                    <option value="{{ $tenant->id }}" {{ old('tenant_id') == $tenant->id ? 'selected' : '' }}>{{ $tenant->name }}</option>
                                @endforeach
                            </select>
                            @error('tenant_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label for="room_id" class="form-label">Kamar <span class="text-danger">*</span></label>
                        <select name="room_id" id="room_id" class="form-select @error('room_id') is-invalid @enderror" required>
                            <option value="">Pilih Kamar</option>
                            @foreach($availableRooms as $room)
                                <option value="{{ $room->id }}" data-price="{{ $room->price }}" data-kos="{{ $room->kos_id }}" {{ old('room_id') == $room->id ? 'selected' : '' }}>
                                    {{ $room->room_number }} - {{ $room->floor }} (Rp {{ number_format($room->price, 0, ',', '.') }})@if($isTenant) - {{ $room->kos?->name ?? '-' }}@endif
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text d-none" id="room-empty-hint">Belum ada kamar kosong di kos yang dipilih.</div>
                        @error('room_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="start_date" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="start_date" value="{{ old('start_date') }}" class="form-control @error('start_date') is-invalid @enderror" required>
                        @error('start_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="end_date" class="form-label">Tanggal Selesai</label>
                        <input type="date" name="end_date" id="end_date" value="{{ old('end_date') }}" class="form-control @error('end_date') is-invalid @enderror">
                        @error('end_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="rent_price" class="form-label">Harga Sewa (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" data-currency name="rent_price" id="rent_price" value="{{ old('rent_price') }}" class="form-control @error('rent_price') is-invalid @enderror" placeholder="0" required {{ auth()->user()->role === 'tenant' ? 'readonly' : '' }}>
                        <div class="form-text">Harga otomatis mengikuti harga kamar yang dipilih.</div>
                        @error('rent_price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if(auth()->user()->role !== 'tenant')
                        <div class="col-md-6">
                            <label for="deposit" class="form-label">Deposit (Rp)</label>
                            <input type="text" inputmode="numeric" data-currency name="deposit" id="deposit" value="{{ old('deposit') }}" class="form-control @error('deposit') is-invalid @enderror" placeholder="0">
                            @error('deposit')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="notes" class="form-label">Catatan</label>
                            <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    @if($isTenant)
                        <div class="col-12">
                            <hr>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <h5 class="mb-0 fw-bold text-dark">Pembayaran Awal</h5>
                                <span class="badge bg-warning text-dark">Wajib</span>
                            </div>
                            <p class="text-muted small mb-3">
                                Saat sewa dibuat, Anda wajib melakukan <strong>pembayaran awal</strong> sebesar harga
                                sewa kamar bulan pertama (Rp <span id="initial-amount" class="fw-bold">0</span>).
                                Pembayaran menunggu verifikasi oleh pihak kos.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="payment_method" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                                    <select name="payment_method" id="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                        <option value="">Pilih Metode</option>
                                        <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Tunai (Bayar di tempat)</option>
                                        <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Transfer Bank</option>
                                        <option value="qris" {{ old('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                                    </select>
                                    @error('payment_method')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 d-none" id="account-select-wrap">
                                    <label for="payment_account_id" class="form-label">Tujuan Pembayaran <span class="text-danger">*</span></label>
                                    <select name="payment_account_id" id="payment_account_id" class="form-select @error('payment_account_id') is-invalid @enderror">
                                        <option value="">Pilih Rekening / QRIS</option>
                                        @foreach($accounts ?? [] as $acc)
                                            <option
                                                value="{{ $acc->id }}"
                                                data-method="{{ $acc->method }}"
                                                @selected(old('payment_account_id') == $acc->id)
                                            >
                                                @if($acc->method === 'bank_transfer')
                                                    {{ $acc->bank_name }} {{ $acc->account_number }} â€” {{ $acc->account_name }}
                                                @else
                                                    QRIS â€” {{ $acc->account_name }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Pilih rekening tujuan transfer atau QRIS yang Anda gunakan.</div>
                                    @error('payment_account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 d-none" id="account-bank-wrap">
                                    <div class="alert alert-secondary border-start border-4 border-primary mb-0">
                                        <h6 class="fw-bold mb-2 text-dark">Nomor Rekening Kami (Transfer Bank)</h6>
                                        @forelse($bankAccounts ?? [] as $account)
                                            <div class="mb-2 pb-2 border-bottom border-light-subtle">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="fw-semibold">{{ $account->bank_name }}</span>
                                                    <span class="fw-bold text-primary">{{ $account->account_number }}</span>
                                                </div>
                                                <div class="small text-muted">a.n. {{ $account->account_name }}</div>
                                            </div>
                                        @empty
                                            <p class="mb-0 text-muted small">Belum ada nomor rekening bank. Silakan hubungi pengelola kos.</p>
                                        @endforelse
                                        <p class="mb-0 small text-muted mt-1">Transfer ke rekening di atas, lalu unggah bukti pembayaran.</p>
                                    </div>
                                </div>

                                <div class="col-12 d-none" id="account-qris-wrap">
                                    <div class="alert alert-secondary border-start border-4 border-success mb-0">
                                        <h6 class="fw-bold mb-2 text-dark">QRIS Kami (Scan untuk Bayar)</h6>
                                        @forelse($qrisAccounts ?? [] as $account)
                                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                                @if($account->qr_barcode)
                                                    <img src="{{ asset('storage/' . $account->qr_barcode) }}" alt="QRIS" class="rounded border bg-white" style="max-width: 180px; max-height: 180px;">
                                                @else
                                                    <p class="mb-0 text-muted small">Belum ada foto QRIS. Silakan hubungi pengelola kos.</p>
                                                @endif
                                                <div class="small text-muted">{{ $account->description }}@if($account->account_name)<br>a.n. {{ $account->account_name }}@endif</div>
                                            </div>
                                        @empty
                                            <p class="mb-0 text-muted small">Belum ada QRIS. Silakan hubungi pengelola kos.</p>
                                        @endforelse
                                        <p class="mb-0 small text-muted mt-1">Pindai kode QRIS di atas, lalu unggah bukti pembayaran.</p>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="proof" class="form-label">Bukti Pembayaran <span class="text-danger">*</span></label>
                                    <input type="file" name="proof" id="proof" class="form-control @error('proof') is-invalid @enderror" accept="image/*,.pdf" required>
                                    <div class="form-text">Unggah bukti transfer/pembayaran yang sudah dilakukan.</div>
                                    @error('proof')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const priceMap = {};
        document.querySelectorAll('#room_id option').forEach(option => {
            if (option.dataset.price !== undefined) {
                priceMap[option.value] = option.dataset.price;
            }
        });

        const roomSelect = document.getElementById('room_id');
        const priceInput = document.getElementById('rent_price');
        const initialAmount = document.getElementById('initial-amount');

        const kosSelect = document.getElementById('kos_id');
        const roomEmptyHint = document.getElementById('room-empty-hint');

        function filterRoomsByKos() {
            if (!kosSelect) {
                return;
            }

            const kosId = kosSelect.value;
            let firstVisible = null;
            let visibleCount = 0;

            Array.from(roomSelect.options).forEach(opt => {
                if (!opt.value) {
                    opt.hidden = false;
                    opt.disabled = false;
                    return;
                }

                const match = !kosId || opt.dataset.kos === kosId;
                opt.hidden = !match;
                opt.disabled = !match;

                if (match) {
                    visibleCount++;
                    if (!firstVisible) firstVisible = opt.value;
                }
            });

            const currentVisible = roomSelect.value
                && Array.from(roomSelect.options).some(o => o.value === roomSelect.value && !o.disabled);

            if (!currentVisible) {
                roomSelect.value = firstVisible || '';
            }

            if (roomEmptyHint) {
                roomEmptyHint.classList.toggle('d-none', !(kosId && visibleCount === 0));
            }

            syncPrice();
        }

        const methodSelect = document.getElementById('payment_method');
        const bankWrap = document.getElementById('account-bank-wrap');
        const qrisWrap = document.getElementById('account-qris-wrap');
        const accountWrap = document.getElementById('account-select-wrap');
        const accountSelect = document.getElementById('payment_account_id');

        function formatRp(n) { return new Intl.NumberFormat('id-ID').format(n || 0); }

        function syncPrice() {
            if ('{{ $isTenant }}' && priceMap[roomSelect.value]) {
                priceInput.value = priceMap[roomSelect.value];
            }
            if (initialAmount) {
                initialAmount.textContent = formatRp(priceMap[roomSelect.value] || 0);
            }
        }

        function toggleMethodFields() {
            const method = methodSelect ? methodSelect.value : '';
            if (bankWrap) bankWrap.classList.toggle('d-none', method !== 'bank_transfer');
            if (qrisWrap) qrisWrap.classList.toggle('d-none', method !== 'qris');
            if (accountWrap) {
                const show = method !== '' && method !== 'cash';
                accountWrap.classList.toggle('d-none', !show);
                if (show && accountSelect) {
                    let firstValid = null;
                    Array.from(accountSelect.options).forEach(opt => {
                        if (!opt.value) { opt.hidden = false; opt.disabled = false; return; }
                        const match = opt.getAttribute('data-method') === method;
                        opt.hidden = !match;
                        opt.disabled = !match;
                        if (match && !firstValid) firstValid = opt.value;
                    });
                    const current = accountSelect.value;
                    const currentValid = accountSelect.querySelector('option[data-method="' + method + '"][value="' + current + '"]');
                    if (!currentValid && firstValid) accountSelect.value = firstValid;
                    else if (!currentValid) accountSelect.value = '';
                }
            }
        }

        roomSelect.addEventListener('change', syncPrice);
        if (methodSelect) methodSelect.addEventListener('change', toggleMethodFields);
        if (kosSelect) kosSelect.addEventListener('change', filterRoomsByKos);
        filterRoomsByKos();
        toggleMethodFields();
    </script>
</x-app-layout>
