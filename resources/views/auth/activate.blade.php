<x-guest-layout>
    <div class="text-center mb-4">
        <h1 class="h4">Tahap 2 Masukkan Kode Unik</h1>
        <p class="text-muted small mb-0">Aktifkan akun Anda dengan kode unik yang dikirim programmer ke email.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="alert">
            {!! session('status') !!}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger pb-0 pt-3">
            <ul class="mb-2 ps-3">
                @foreach ($errors->all() as $error)
                    <li class="small">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="card shadow-sm p-4">
        @csrf
        <input type="hidden" name="role" value="{{ old('role', 'owner') }}">

        <div class="mb-3">
            <label for="email" class="form-label">Email yang didaftarkan</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"
                class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="code" class="form-label">Kode Unik Registrasi</label>
            <input id="code" type="text" name="code" value="{{ old('code') }}" required
                class="form-control text-uppercase text-center fw-bold @error('code') is-invalid @enderror"
                placeholder="Masukkan kode unik dari email Anda">
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-success w-100">Aktifkan Akun</button>

        <p class="text-center small mt-3 mb-0">
            Belum terdaftar? <a href="{{ route('login') }}">Daftar akun baru</a>.
        </p>
    </form>
</x-guest-layout>