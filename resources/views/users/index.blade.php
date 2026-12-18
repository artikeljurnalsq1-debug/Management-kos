<x-app-layout pageTitle="Daftar Pengguna">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0 fw-bold text-dark">Daftar Pengguna</h4>
        <a href="{{ route('users.create') }}" class="btn btn-primary">+ Tambah Pengguna</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Nama</th>
                            <th class="small text-uppercase text-secondary">Email</th>
                            <th class="small text-uppercase text-secondary">Role</th>
                            <th class="small text-uppercase text-secondary">Kos</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="align-middle">{{ $user->name }}</td>
                                <td class="align-middle">{{ $user->email }}</td>
                                <td class="align-middle">
                                    @if($user->role === 'owner')
                                        <span class="badge bg-primary">Owner</span>
                                    @elseif($user->role === 'admin')
                                        <span class="badge bg-success">Admin</span>
                                    @elseif($user->role === 'tenant')
                                        <span class="badge bg-secondary">Penyewa</span>
                                    @else
                                        <span class="badge bg-danger">Programmer</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if(in_array($user->role, ['admin', 'tenant']) && $user->kos_id)
                                        <span class="badge bg-light text-dark border">{{ $user->kos?->name ?? '-' }}</span>
                                    @elseif($user->role === 'admin')
                                        <span class="badge bg-warning text-dark">Belum ditautkan</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <a href="{{ route('users.edit', $user->id) }}" class="btn btn-link btn-sm text-info p-0 me-2 text-decoration-none">Edit</a>
                                    <a href="{{ route('users.access.edit', $user->id) }}" class="btn btn-link btn-sm text-success p-0 me-2 text-decoration-none">Pengaturan</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada data pengguna.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $users->links() }}
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <h6 class="fw-semibold mb-1">Struktur Pengguna per Owner</h6>
                    <p class="text-muted small mb-0">
                        Siapa saja yang mengikuti tiap owner &mdash; jumlah beserta nama admin dan penyewa
                        pada kos miliknya.
                    </p>
                </div>
                <div class="text-end small text-muted">
                    {{ count($ownerGroups) }} owner &middot;
                    {{ collect($ownerGroups)->sum(fn ($g) => $g['admins']->count()) }} admin &middot;
                    {{ collect($ownerGroups)->sum(fn ($g) => $g['tenants']->count()) }} penyewa
                </div>
            </div>

            <div class="table-responsive mt-3">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Owner</th>
                            <th class="small text-uppercase text-secondary">Kos</th>
                            <th class="small text-uppercase text-secondary">Admin</th>
                            <th class="small text-uppercase text-secondary">Penyewa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ownerGroups as $group)
                            @php $owner = $group['owner']; @endphp
                            <tr>
                                <td class="align-middle">
                                    <span class="badge bg-primary">Owner</span>
                                    <div class="fw-medium">{{ $owner->name }}</div>
                                    <div class="small text-muted">{{ $owner->email }}</div>
                                </td>
                                <td class="align-middle">
                                    @forelse($group['kos'] as $k)
                                        <span class="badge bg-light text-dark border">{{ $k->name }}</span>
                                    @empty
                                        <span class="text-muted small">Belum punya kos</span>
                                    @endforelse
                                </td>
                                <td class="align-middle">
                                    <span class="badge bg-success">{{ $group['admins']->count() }} admin</span>
                                    <div class="small text-muted">
                                        @if($group['admins']->isEmpty())
                                            &ndash;
                                        @else
                                            {{ $group['admins']->pluck('name')->join(', ') }}
                                        @endif
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <span class="badge bg-secondary">{{ $group['tenants']->count() }} penyewa</span>
                                    <div class="small text-muted">
                                        @if($group['tenants']->isEmpty())
                                            &ndash;
                                        @else
                                            {{ $group['tenants']->pluck('name')->join(', ') }}
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada data owner.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-body">
            <h6 class="fw-semibold mb-1">Pengguna Baru</h6>
            <p class="text-muted small mb-3">
                Pendaftar yang sudah mengisi data (nama, email, password) tetapi belum mendapat kode unik.
                Tekan tombol di bawah untuk membuat &amp; mengirim kode unik, agar akun aktif pada langkah kedua.
            </p>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Nama</th>
                            <th class="small text-uppercase text-secondary">Email</th>
                            <th class="small text-uppercase text-secondary">Hak Akses</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingUsers as $pend)
                            <tr>
                                <td class="align-middle">{{ $pend->name }}</td>
                                <td class="align-middle">{{ $pend->email }}</td>
                                <td class="align-middle">
                                    @if($pend->role === 'owner')
                                        <span class="badge bg-primary">Owner</span>
                                    @elseif($pend->role === 'admin')
                                        <span class="badge bg-success">Admin</span>
                                    @else
                                        <span class="badge bg-secondary">Penyewa</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <form action="{{ route('registration-codes.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="role" value="{{ $pend->role }}">
                                        <input type="hidden" name="target_email" value="{{ $pend->email }}">
                                        <input type="hidden" name="expire_days" value="7">
                                        @if($pend->role === 'admin')
                                            <div class="mb-1">
                                                <select name="kos_id" class="form-select form-select-sm" required>
                                                    <option value="">Pilih Kos</option>
                                                    @foreach($kosList ?? [] as $kos)
                                                        <option value="{{ $kos->id }}" {{ (int) $pend->kos_id === (int) $kos->id ? 'selected' : '' }}>{{ $kos->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                        <button class="btn btn-sm btn-primary text-nowrap">Buat &amp; Kirim Kode Unik</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada pendaftar baru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-body">
            <h6 class="fw-semibold mb-1">Kode Unik Registrasi</h6>
            <p class="text-muted small mb-3">
                Kode digunakan untuk pendaftaran akun baru (Owner/Admin/Penyewa). Kode dikirim otomatis ke email tujuan bila email diisi.
            </p>

            <form action="{{ route('registration-codes.store') }}" method="POST" class="row g-2 align-items-end border rounded p-3 bg-light mb-3">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small">Hak Akses</label>
                    <select name="role" id="reg-role" class="form-select form-select-sm">
                        <option value="owner">Owner</option>
                        <option value="admin">Admin</option>
                        <option value="tenant">Penyewa</option>
                    </select>
                </div>
                <div class="col-md-3" id="reg-kos-wrap">
                    <label class="form-label small">Kos (untuk Admin)</label>
                    <select name="kos_id" id="reg-kos" class="form-select form-select-sm">
                        <option value="">Pilih Kos</option>
                        @foreach($kosList ?? [] as $kos)
                            <option value="{{ $kos->id }}">{{ $kos->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Email Penerima</label>
                    <input type="email" name="target_email" class="form-control form-control-sm" placeholder="contoh@gmail.com">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Berlaku (hari)</label>
                    <input type="number" name="expire_days" value="7" min="1" max="30" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-dark btn-sm w-100">+ Buat &amp; Kirim</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-secondary">Kode</th>
                            <th class="small text-uppercase text-secondary">Hak Akses</th>
                            <th class="small text-uppercase text-secondary">Kos</th>
                            <th class="small text-uppercase text-secondary">Email Tujuan</th>
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary">Dibuat</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrationCodes as $code)
                            <tr>
                                <td class="align-middle fw-bold font-monospace">{{ auth()->user()->role === 'programmer' ? $code->code : '••••••••' }}</td>
                                <td class="align-middle">
                                    @if($code->role === 'owner')
                                        <span class="badge bg-primary">Owner</span>
                                    @elseif($code->role === 'admin')
                                        <span class="badge bg-success">Admin</span>
                                    @else
                                        <span class="badge bg-secondary">Penyewa</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if($code->kos_id)
                                        <span class="badge bg-light text-dark border">{{ $code->kos?->name ?? '-' }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if($code->target_email)
                                        {{ $code->target_email }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if($code->isUsed())
                                        <span class="badge bg-danger">Terpakai ({!! $code->user?->name ? e($code->user->name) : '-' !!})</span>
                                    @elseif($code->isExpired())
                                        <span class="badge bg-warning text-dark">Kedaluwarsa</span>
                                    @else
                                        <span class="badge bg-success">Tersedia</span>
                                    @endif
                                </td>
                                <td class="align-middle small">{{ $code->created_at?->format('d M Y H:i') }}</td>
                                <td class="align-middle">
                                    <div class="d-flex gap-2 align-items-center">
                                        <form action="{{ route('registration-codes.send', $code->id) }}" method="POST" class="d-flex gap-2">
                                            @csrf
                                            <input type="email" name="target_email" placeholder="email tujuan" required
                                                class="form-control form-control-sm" style="width: 170px;"
                                                value="{{ $code->target_email }}">
                                            <button class="btn btn-sm btn-outline-success">Kirim</button>
                                        </form>
                                        <form action="{{ route('registration-codes.destroy', $code->id) }}" method="POST" onsubmit="return confirm('Hapus kode ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada kode registrasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const roleSelect = document.getElementById('reg-role');
            const kosWrap = document.getElementById('reg-kos-wrap');
            const kosSelect = document.getElementById('reg-kos');

            if (!roleSelect || !kosWrap) {
                return;
            }

            function toggleKos() {
                const isAdmin = roleSelect.value === 'admin';
                kosWrap.classList.toggle('d-none', !isAdmin);
                if (kosSelect) kosSelect.required = isAdmin;
            }

            roleSelect.addEventListener('change', toggleKos);
            toggleKos();
        })();
    </script>
</x-app-layout>
