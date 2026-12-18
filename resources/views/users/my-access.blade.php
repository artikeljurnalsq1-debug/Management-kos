<x-app-layout pageTitle="Pengaturan Saya">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Pengaturan &mdash; Hak Akses Saya</h4>
            <p class="text-muted mb-0 small">
                {{ $user->name }} &mdash;
                <span class="badge bg-primary">{{ \App\Models\User::roleLabel($user->role) }}</span>
            </p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-semibold">Menu yang dapat Anda akses</h6>
            <p class="text-muted small">
                Hak akses dikelola oleh Owner/Admin melalui Daftar Pengguna.
                Menu tidak sesuai kebutuhan? Hubungi pemilik kos.
            </p>

            <div class="row g-3">
                @foreach ($roleMenus as $menu)
                    @php
                        $granted = auth()->user()->canAccessMenu($menu);
                        $label = \App\Http\Controllers\UserAccessController::MENU_LABELS[$menu] ?? ucfirst($menu);
                    @endphp
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card p-3 mb-0 h-100 {{ $granted ? 'border-success' : 'border-secondary' }}">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>{{ $label }}</span>
                                <span class="badge {{ $granted ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $granted ? 'Diizinkan' : 'Tidak' }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>