<x-guest-layout>
    <p class="text-muted small">
        Terima kasih sudah mendaftar! Sebelum mulai, verifikasi email Anda melalui link yang telah kami kirim. Jika tidak menerima email, kami akan mengirimkan ulang.
    </p>

    @if(session('status') == 'verification-link-sent')
        <div class="alert alert-success" role="alert">
            Link verifikasi baru telah dikirim ke email Anda.
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mt-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Kirim Ulang Email Verifikasi</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link link-danger text-decoration-none">Keluar</button>
        </form>
    </div>
</x-guest-layout>