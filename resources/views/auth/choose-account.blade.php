<x-guest-layout>
    <div class="text-center mb-3">
        <h1 class="h5 fw-bold text-dark">Pilih Akun</h1>
        <p class="text-muted small mb-0">Beberapa akun masih aktif di perangkat ini.</p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif

    @php $users = \App\Models\User::query()->whereIn('id', array_column($accounts, 'user_id'))->get()->keyBy('id'); @endphp

    @forelse($accounts as $account)
        @if(isset($users[$account['user_id']]))
            <form method="POST" action="{{ route('switcher.switch') }}" class="mb-2">
                @csrf
                <input type="hidden" name="user_id" value="{{ $account['user_id'] }}">
                <button type="submit" class="btn btn-outline-primary w-100 text-start d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-primary bg-opacity-25 text-primary d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        {{ strtoupper(substr($account['name'], 0, 1)) }}
                    </span>
                    <span>
                        <span class="d-block fw-semibold">{{ $account['name'] }}</span>
                        <span class="small text-muted d-block">{{ $account['email'] }}
                            &middot; {{ ucfirst($account['role']) }}</span>
                    </span>
                </button>
            </form>
        @endif
    @empty
        <div class="alert alert-secondary text-center small py-3">Tidak ada akun tersimpan.</div>
    @endforelse

    <hr>

    <div class="d-grid gap-2">
        <a href="{{ route('login') }}" class="btn btn-primary">Masuk dengan Akun Lain</a>
    </div>
</x-guest-layout>