<x-guest-layout>
    @php $switchMode = $switchMode ?? false; @endphp

    @if($switchMode)
        <div class="alert alert-primary">
            <div class="fw-semibold mb-1">Tambah Akun Lain</div>
            <div class="small mb-0">
                Anda tetap login sebagai <strong>{{ auth()->user()->name }}</strong>.
                Setelah login di sini, akun baru ikut tersimpan dan Anda berpindah ke akun tersebut.
            </div>
        </div>
    @endif

    @if(session('status'))
        <div class="alert alert-success" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger pb-0 pt-3">
            <ul class="mb-2 ps-3">
                @foreach($errors->all() as $error)
                    <li class="small">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Pilihan hak akses --}}
    <div class="mb-4">
        <label class="fw-semibold text-muted small text-uppercase d-block mb-2">Masuk sebagai</label>
        <div class="row g-2">
            @foreach(['owner' => 'Owner', 'admin' => 'Admin', 'tenant' => 'Penyewa', 'programmer' => 'Programmer'] as $value => $label)
                <div class="col-6 col-md-3">                    <input type="radio" class="btn-check" name="role-pick" id="role-{{ $value }}"
                        value="{{ $value }}" @checked(old('role', 'owner') === $value)>
                    <label for="role-{{ $value }}" class="btn btn-outline-primary w-100 role-btn">{{ $label }}</label>
                </div>
            @endforeach
        </div>
    </div>

    <ul class="nav nav-tabs nav-fill mb-4" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ !session('register_errors') && !$errors->has('code') ? 'active' : '' }}" id="tab-login" data-bs-toggle="tab" data-bs-target="#panel-login" type="button" role="tab">
                Masuk
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ session('register_errors') || $errors->has('code') ? 'active' : '' }}" id="tab-register" data-bs-toggle="tab" data-bs-target="#panel-register" type="button" role="tab">
                Daftar Akun Baru
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- Login --}}
        <div class="tab-pane fade {{ !session('register_errors') && !$errors->has('code') ? 'show active' : '' }}" id="panel-login" role="tabpanel">
            <form method="POST" action="{{ $switchMode ? route('switcher.add.store') : route('login') }}">
                @csrf
                @if($switchMode)
                    <input type="hidden" name="switch" value="1">
                @endif
                <input type="hidden" name="role" id="login-role" value="{{ old('role', 'owner') }}">

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        class="form-control @error('email') is-invalid @enderror">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                        class="form-control @error('password') is-invalid @enderror">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @error('role')
                    <div class="alert alert-warning py-2 small mb-3">
                        <i></i> {{ $message }}
                    </div>
                @enderror

                <div class="mb-3 form-check">
                    <input id="remember_me" type="checkbox" name="remember" class="form-check-input">
                    <label for="remember_me" class="form-check-label text-muted">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>
        </div>

        {{-- Registrasi: dua form terpisah --}}
        <div class="tab-pane fade {{ session('register_errors') || $errors->has('code') ? 'show active' : '' }}" id="panel-register" role="tabpanel">

            @if (session('status'))
                <div class="alert alert-success">{!! session('status') !!}</div>
            @endif

            {{-- FORM 1: pendaftaran mandiri hanya untuk Owner (privasi data kos) --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h6 class="fw-semibold mb-1">Tahap 1 Buat Akun Baru</h6>
                    <p class="text-muted small mb-3">
                        Pendaftaran mandiri di sini khusus untuk akun <strong>Owner</strong>. Isi nama, email, dan password.
                        Kode unik tidak diperlukan di sini &mdash; kode dikirim terpisah ke email Anda.
                    </p>
                    <div class="alert alert-warning py-2 small mb-3">
                        Akun <strong>Admin</strong> dan <strong>Penyewa</strong> dibuat oleh pemilik kos melalui menu pengelolaan akun
                        (agar setiap pengguna hanya terhubung ke kos yang dikelola dan data antar owner tetap aman).
                    </div>

                    <form method="POST" action="{{ route('register') }}">
                        @csrf
                        <input type="hidden" name="role" id="register-role" value="owner">

                        <div class="mb-3">
                            <label for="name" class="form-label">Nama</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                                class="form-control @error('name') is-invalid @enderror">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email-reg" class="form-label">Email</label>
                            <input id="email-reg" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="password-reg" class="form-label">Password</label>
                                <input id="password-reg" type="password" name="password" required autocomplete="new-password"
                                    class="form-control @error('password') is-invalid @enderror">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                                    class="form-control">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Hak Akses</label>
                            <input type="text" class="form-control" value="Owner" disabled>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Daftar (Tahap 1)</button>
                    </form>
                </div>
            </div>

            <div class="alert alert-info py-2 small">
                <i></i> Setelah mendaftar, Anda akan dibawa ke halaman <strong>Tahap 2</strong> untuk
                memasukkan kode unik yang dikirim programmer ke email Anda. Pendaftar tanpa kode unik
                belum bisa login.
            </div>
        </div>
    </div>
</x-guest-layout>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const roleLabels = { owner: 'Owner', admin: 'Admin', tenant: 'Penyewa', programmer: 'Programmer' };
    function filterKosByOwner() {
        const ownerEl = document.getElementById('owner_id');
        const kosEl = document.getElementById('kos_id');
        if (!kosEl) return;

        const ownerId = ownerEl ? ownerEl.value : '';
        let firstVisible = null;

        Array.from(kosEl.options).forEach(opt => {
            if (!opt.value) {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            const match = !ownerId || opt.dataset.owner === ownerId;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstVisible) firstVisible = opt.value;
        });

        const current = kosEl.value;
        const currentVisible = current && Array.from(kosEl.options).some(o => o.value === current && !o.disabled);
        if (currentVisible) return;

        // Tanpa owner terpilih, kos masih boleh banyak; begitu owner dipilih,
        // kos yang bukan miliknya disembunyikan.
        kosEl.value = (ownerId && firstVisible) ? firstVisible : '';
    }

    function applyRole(val) {
        // Hanya login yang mengikuti pilihan role; pendaftaran mandiri terkunci ke Owner.
        const loginRole = document.getElementById('login-role');
        if (loginRole) loginRole.value = val;
        const registerRole = document.getElementById('register-role');
        if (registerRole) registerRole.value = 'owner';
    }

    document.querySelectorAll('input[name="role-pick"]').forEach(radio => {
        radio.addEventListener('change', () => applyRole(radio.value));
    });
    const ownerEl = document.getElementById('owner_id');
    if (ownerEl) ownerEl.addEventListener('change', filterKosByOwner);
    const checkedRole = document.querySelector('input[name="role-pick"]:checked');
    if (checkedRole) applyRole(checkedRole.value);
</script>