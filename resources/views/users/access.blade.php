<x-app-layout pageTitle="Pengaturan Akses User">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Pengaturan &mdash; Hak Akses User</h4>
            <p class="text-muted mb-0 small">
                {{ $user->name }} &mdash;
                <span class="badge bg-primary">{{ \App\Models\User::roleLabel($user->role) }}</span>
            </p>
        </div>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">&larr; Kembali</a>
    </div>

    <form method="POST" action="{{ route('users.access.update', $user->id) }}">
        @csrf
        @method('PUT')

        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="fw-semibold">Pilih menu yang boleh diakses {{ $user->name }}</h6>
                <p class="text-muted small">
                    Kosongkan semua untuk kembali ke akses penuh (belum diatur).
                </p>

                <div class="row g-3">
                    @php
                        $allowed = $current;
                        $checkedAll = $allowed === null;
                    @endphp
                    @foreach (\App\Http\Controllers\UserAccessController::MENU_LABELS as $key => $label)
                        @php
                            $checked = $checkedAll || in_array($key, $allowed, true);
                        @endphp
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="form-check card p-3 mb-0">
                                <input class="form-check-input" type="checkbox" name="menus[]" value="{{ $key }}"
                                    id="menu-{{ $key }}" @checked($checked)>
                                <label class="form-check-label" for="menu-{{ $key }}">
                                    {{ $label }}
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan Hak Akses</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </form>
</x-app-layout>