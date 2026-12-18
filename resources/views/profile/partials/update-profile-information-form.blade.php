<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="mb-3">
        <label for="name" class="form-label">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
            class="form-control @error('name') is-invalid @enderror">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
            class="form-control @error('email') is-invalid @enderror">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
            <div class="form-text">
                Alamat email Anda belum diverifikasi.
                <button form="send-verification" class="btn btn-link btn-sm p-0 text-decoration-none">Klik di sini untuk mengirim ulang email verifikasi.</button>
            </div>

            @if(session('status') === 'verification-link-sent')
                <div class="alert alert-success mt-2 mb-0">Link verifikasi baru telah dikirim ke email Anda.</div>
            @endif
        @endif
    </div>

    <div class="d-flex align-items-center gap-3">
        <button type="submit" class="btn btn-primary">Simpan</button>
        @if(session('status') === 'profile-updated')
            <span class="text-success small">Tersimpan.</span>
        @endif
    </div>
</form>