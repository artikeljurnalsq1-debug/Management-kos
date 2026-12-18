<x-guest-layout>
    <p class="text-muted small">
        Lupa password? Tidak masalah. Berikan email Anda dan kami akan mengirimkan link reset password.
    </p>

    @if(session('status'))
        <div class="alert alert-success" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <a class="small text-decoration-none" href="{{ route('login') }}">Kembali ke login</a>
            <button type="submit" class="btn btn-primary px-4">Kirim Link Reset</button>
        </div>
    </form>
</x-guest-layout>