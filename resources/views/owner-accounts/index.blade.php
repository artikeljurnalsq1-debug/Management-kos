<x-app-layout pageTitle="Kelola Akun Admin & Penyewa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0 fw-bold text-dark">Kelola Akun Admin &amp; Penyewa</h4>
            <p class="text-muted small mb-0">Buat akun untuk kos Anda sendiri. Data akun tidak ditampilkan ke owner lain.</p>
        </div>
        <a href="{{ route('owner-accounts.create') }}" class="btn btn-primary">+ Buat Akun</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Kos Anda</div>
                <div class="fs-4 fw-bold">{{ $summary['kos'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Akun Admin</div>
                <div class="fs-4 fw-bold text-success">{{ $summary['admin'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Akun Penyewa</div>
                <div class="fs-4 fw-bold text-secondary">{{ $summary['tenant'] }}</div>
            </div></div>
        </div>
    </div>

    <div class="alert alert-info small">
        <strong>Privasi:</strong> Halaman ini hanya menampilkan akun admin/penyewa yang terhubung ke kos milik Anda.
        Owner lain tidak bisa melihat atau mengelola akun ini. Untuk pendaftaran mandiri publik, sistem tetap membatasi hanya Owner.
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
                            <th class="small text-uppercase text-secondary">Status</th>
                            <th class="small text-uppercase text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @if($user->role === 'admin')
                                        <span class="badge bg-success">Admin</span>
                                    @else
                                        <span class="badge bg-secondary">Penyewa</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $user->kos?->name ?? '-' }}</span></td>
                                <td>
                                    @if($user->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Belum aktif</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('owner-accounts.edit', $user->id) }}" class="btn btn-link btn-sm text-info p-0 me-2 text-decoration-none">Edit</a>
                                    <form action="{{ route('owner-accounts.destroy', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada akun admin/penyewa untuk kos Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
