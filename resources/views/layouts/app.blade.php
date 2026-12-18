<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} @isset($pageTitle) - {{ $pageTitle }} @endisset</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

        <style>
            :root {
                --kos-primary: #1050f0;
                --kos-primary-dark: #0c3fd0;
                --kos-primary-soft: #e8efff;
                --kos-sidebar-1: #001a4d;
                --kos-sidebar-2: #001030;
                --kos-bg: #f0f2f7;
                --kos-success: #00a050;
                --kos-warning: #f09000;
                --kos-danger: #e01020;
                --kos-info: #1060f0;
                --kos-radius: 14px;
            }
            body { background-color: var(--kos-bg); }
            .sidebar {
                width: 250px;
                height: 100vh;
                max-height: 100vh;
                background: linear-gradient(180deg, var(--kos-sidebar-1) 0%, var(--kos-sidebar-2) 60%);
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                z-index: 1030;
                overflow-y: auto;
                overflow-x: hidden;
            }
            .sidebar .nav-link {
                color: #b9c8ec;
                border-radius: .6rem;
                padding: .55rem 1rem;
                font-size: .9rem;
            }
            .sidebar .nav-link:hover { color: #fff; background: rgba(255,255,255,.08); }
            .sidebar .nav-link.active {
                color: #fff;
                background: linear-gradient(90deg, var(--kos-primary), #3b6dff);
                box-shadow: 0 6px 14px rgba(16,80,240,.35);
            }
            .sidebar .nav-section {
                font-size: .7rem;
                text-transform: uppercase;
                letter-spacing: .08em;
                color: #7e93bd;
                padding: 1rem 1rem .35rem;
                margin-top: .5rem;
            }
            .sidebar-brand { border-bottom: 1px solid rgba(255,255,255,.08); }
            .main-wrapper { margin-left: 250px; }
            @media (max-width: 991.98px) {
                .main-wrapper { margin-left: 0; }
                .sidebar { left: -250px; transition: left .25s ease; }
                .sidebar.show { left: 0; }
                .sidebar-backdrop {
                    position: fixed; inset: 0; background: rgba(0,0,0,.5);
                    z-index: 1029; display: none;
                }
                .sidebar-backdrop.show { display: block; }
            }

            .btn-primary { background-color: var(--kos-primary); border-color: var(--kos-primary); }
            .btn-primary:hover, .btn-primary:focus { background-color: var(--kos-primary-dark); border-color: var(--kos-primary-dark); }
            .text-kos-primary { color: var(--kos-primary) !important; }
            .bg-kos-primary { background-color: var(--kos-primary) !important; }

            .kos-card {
                background: #fff;
                border: 0;
                border-radius: var(--kos-radius);
                box-shadow: 0 1px 3px rgba(0,10,40,.08);
            }
            .kos-card-header {
                padding: 1rem 1.25rem;
                border-bottom: 1px solid #eef1f7;
            }
            .kos-stat-icon {
                width: 52px;
                height: 52px;
                border-radius: 14px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.4rem;
                flex-shrink: 0;
            }
            .icon-soft-blue { background: #e8efff; color: var(--kos-primary); }
            .icon-soft-green { background: #e1f7ec; color: var(--kos-success); }
            .icon-soft-orange { background: #fff2e0; color: var(--kos-warning); }
            .icon-soft-red { background: #fde9ea; color: var(--kos-danger); }
            .icon-soft-indigo { background: #efe9ff; color: #5b34d1; }
            .icon-soft-cyan { background: #e3f4fb; color: #0e8fc4; }

            .badge-soft-success { background: #e1f7ec; color: var(--kos-success); }
            .badge-soft-warning { background: #fff2e0; color: #b96a00; }
            .badge-soft-danger { background: #fde9ea; color: var(--kos-danger); }
            .badge-soft-info { background: #e8efff; color: var(--kos-primary); }
            .badge-soft-cyan { background: #e3f4fb; color: #0e8fc4; }
            .badge-soft-secondary { background: #eef1f7; color: #5b6b8c; }

            .table-kos thead th {
                background: #f6f8fc;
                color: #5b6b8c;
                font-size: .72rem;
                text-transform: uppercase;
                letter-spacing: .04em;
                border-bottom: 0;
                white-space: nowrap;
            }
            .table-kos tbody tr:last-child td { border-bottom: 0; }

            /* Upgradasi tampilan kartu lama (berlaku ke seluruh halaman) */
            .card {
                border: 0;
                border-radius: var(--kos-radius);
                box-shadow: 0 1px 3px rgba(0,10,40,.08);
            }
            .btn-dark { background-color: var(--kos-sidebar-2); border-color: var(--kos-sidebar-2); }
            .btn-dark:hover, .btn-dark:focus { background-color: var(--kos-sidebar-1); border-color: var(--kos-sidebar-1); }

            /* Header tabel lama agar seragam dengan tabel baru */
            .table thead.table-light th,
            .table-kos thead th {
                background: #f6f8fc;
                color: #5b6b8c;
                font-size: .72rem;
                text-transform: uppercase;
                letter-spacing: .04em;
                border-bottom: 0;
                white-space: nowrap;
            }
            /* Badge lembut otomatis di dalam tabel */
            .table .badge.bg-success { background: #e1f7ec !important; color: #00a050 !important; }
            .table .badge.bg-warning { background: #fff2e0 !important; color: #b96a00 !important; }
            .table .badge.bg-danger { background: #fde9ea !important; color: #e01020 !important; }
            .table .badge.bg-info { background: #e3f4fb !important; color: #0e8fc4 !important; }
            .table .badge.bg-primary { background: #e8efff !important; color: #1050f0 !important; }
            .table .badge.bg-secondary { background: #eef1f7 !important; color: #5b6b8c !important; }
            .table .badge.bg-light { background: #eef1f7 !important; color: #5b6b8c !important; border: 0 !important; }
        </style>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    </head>
    <body class="font-sans antialiased">
        <aside class="sidebar d-none d-lg-flex flex-column" id="sidebar">
            <div class="sidebar-brand p-3 d-flex align-items-center gap-2">
                <span class="kos-stat-icon icon-soft-blue" style="width:44px;height:44px;font-size:1.2rem;"><i class="bi bi-buildings"></i></span>
                <div>
                    <h1 class="h5 mb-0 text-white fw-bold">Kos Management</h1>
                    <p class="small mb-0" style="color:#7e93bd;">Sistem Manajemen Kos</p>
                </div>
            </div>
            <nav class="nav flex-column px-2 pb-4 pt-2">
                @php $role = auth()->user()->role; @endphp
                @if(auth()->user()->canAccessMenu('dashboard'))
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    Dashboard
                </a>
                @endif

                @include('layouts.partials._kos-switcher')

                <div class="nav-section">Master Data</div>
                @if(auth()->user()->canAccessMenu('rooms'))
                    <a href="{{ route('rooms.index') }}" class="nav-link {{ request()->routeIs('rooms.*') ? 'active' : '' }}">Kamar</a>
                @endif
                @if(auth()->user()->canAccessMenu('tenants'))
                    <a href="{{ route('tenants.index') }}" class="nav-link {{ request()->routeIs('tenants.*') ? 'active' : '' }}">Penghuni</a>
                @endif
                @if(auth()->user()->canAccessMenu('rentals'))
                    <a href="{{ route('rentals.index') }}" class="nav-link {{ request()->routeIs('rentals.*') ? 'active' : '' }}">Sewa</a>
                @endif

                <div class="nav-section">Keuangan</div>
                @if($role === 'owner' || $role === 'admin' || $role === 'tenant')
                    @if(auth()->user()->canAccessMenu('invoices'))
                        <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">Tagihan</a>
                    @endif
                @endif
                @if(auth()->user()->canAccessMenu('payments'))
                    <a href="{{ route('payments.index') }}" class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">Pembayaran</a>
                @endif
                @if($role === 'owner' || $role === 'admin')
                    @if(auth()->user()->canAccessMenu('payment-accounts'))
                        <a href="{{ route('payment-accounts.index') }}" class="nav-link {{ request()->routeIs('payment-accounts.*') ? 'active' : '' }}">Nomor Pembayaran</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('incomes'))
                        <a href="{{ route('incomes.index') }}" class="nav-link {{ request()->routeIs('incomes.*') ? 'active' : '' }}">Pemasukan</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('expenses'))
                        <a href="{{ route('expenses.index') }}" class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">Pengeluaran</a>
                    @endif
                    @if($role === 'owner' && auth()->user()->canAccessMenu('finance-analysis'))
                        <a href="{{ route('finance-analysis.index') }}" class="nav-link {{ request()->routeIs('finance-analysis.*') ? 'active' : '' }}">Analisis Keuangan</a>
                    @endif
                    @if($role === 'owner')
                        <a href="{{ route('owner-accounts.create') }}" class="nav-link {{ request()->routeIs('owner-accounts.create') ? 'active' : '' }}">Tambahkan Akun User</a>
                    @endif
                @endif

                @if($role === 'owner' || $role === 'admin')
                    @if(auth()->user()->canAccessMenu('reports'))
                        <div class="nav-section">Laporan</div>
                        <a href="{{ route('reports.rooms') }}" class="nav-link {{ request()->routeIs('reports.rooms') ? 'active' : '' }}">Laporan Kamar</a>
                        <a href="{{ route('reports.tenants') }}" class="nav-link {{ request()->routeIs('reports.tenants') ? 'active' : '' }}">Laporan Penghuni</a>
                        <a href="{{ route('reports.payments') }}" class="nav-link {{ request()->routeIs('reports.payments') ? 'active' : '' }}">Laporan Pembayaran</a>
                        <a href="{{ route('reports.finance') }}" class="nav-link {{ request()->routeIs('reports.finance') ? 'active' : '' }}">Laporan Keuangan</a>
                    @endif
                @endif

                @if(in_array(auth()->user()->role, ['owner', 'admin']))
                    @include('layouts.partials._system-date-menu')
                @endif

                @if($role === 'owner' || $role === 'admin')
                    <div class="nav-section">Pengaturan</div>
                    @if($role === 'owner')
                        <a href="{{ route('owner-accounts.index') }}" class="nav-link {{ request()->routeIs('owner-accounts.index', 'owner-accounts.edit') ? 'active' : '' }}">Kelola Akun Admin/Penyewa</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('users'))
                        <a href="{{ route('users.create') }}" class="nav-link {{ request()->routeIs('users.create') ? 'active' : '' }}">Buat Akun</a>
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.index', 'users.edit', 'users.access.*') ? 'active' : '' }}">Pengguna</a>
                    @endif
                    <a href="{{ route('my-access') }}" class="nav-link {{ request()->routeIs('my-access') ? 'active' : '' }}">Hak Akses Saya</a>
                @endif

                @if($role === 'programmer')
                    <div class="nav-section">Registrasi Akun</div>
                    @if(auth()->user()->canAccessMenu('registration-codes'))
                        <a href="{{ route('registration-codes.index') }}" class="nav-link {{ request()->routeIs('registration-codes.*') ? 'active' : '' }}">Registrasi</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('users'))
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">Pengguna</a>
                    @endif
                    <div class="nav-section">Pengaturan</div>
                    <a href="{{ route('my-access') }}" class="nav-link {{ request()->routeIs('my-access') ? 'active' : '' }}">Hak Akses Saya</a>
                @endif

                @if(!in_array($role, ['owner', 'admin', 'programmer']))
                    <div class="nav-section">Data Penyewa</div>
                    <a href="{{ route('tenants.create') }}" class="nav-link {{ request()->routeIs('tenants.create') || request()->routeIs('tenants.edit') ? 'active' : '' }}">Data Penyewa Saya</a>
                    <div class="nav-section">Pengaturan</div>
                    <a href="{{ route('my-access') }}" class="nav-link {{ request()->routeIs('my-access') ? 'active' : '' }}">Hak Akses Saya</a>
                @endif
            </nav>
        </aside>

        <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeSidebar()"></div>

        <aside class="sidebar d-lg-none" id="mobileSidebar">
            <div class="sidebar-brand p-3 d-flex justify-content-between align-items-center">
                <span class="text-white fw-bold h5 mb-0">Kos Management</span>
                <button type="button" class="btn-close btn-close-white" onclick="closeSidebar()"></button>
            </div>
            <nav class="nav flex-column px-2 pb-4 pt-2">
                @php $role = auth()->user()->role; @endphp
                @if(auth()->user()->canAccessMenu('dashboard'))
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                @endif
                @include('layouts.partials._kos-switcher')
                <div class="nav-section">Master Data</div>
                @if(auth()->user()->canAccessMenu('rooms'))
                    <a href="{{ route('rooms.index') }}" class="nav-link {{ request()->routeIs('rooms.*') ? 'active' : '' }}">Kamar</a>
                @endif
                @if(auth()->user()->canAccessMenu('tenants'))
                    <a href="{{ route('tenants.index') }}" class="nav-link {{ request()->routeIs('tenants.*') ? 'active' : '' }}">Penghuni</a>
                @endif
                @if(auth()->user()->canAccessMenu('rentals'))
                    <a href="{{ route('rentals.index') }}" class="nav-link {{ request()->routeIs('rentals.*') ? 'active' : '' }}">Sewa</a>
                @endif
                <div class="nav-section">Keuangan</div>
                @if($role === 'owner' || $role === 'admin' || $role === 'tenant')
                    @if(auth()->user()->canAccessMenu('invoices'))
                        <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">Tagihan</a>
                    @endif
                @endif
                @if(auth()->user()->canAccessMenu('payments'))
                    <a href="{{ route('payments.index') }}" class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">Pembayaran</a>
                @endif
                @if($role === 'owner' || $role === 'admin')
                    @if(auth()->user()->canAccessMenu('payment-accounts'))
                        <a href="{{ route('payment-accounts.index') }}" class="nav-link {{ request()->routeIs('payment-accounts.*') ? 'active' : '' }}">Nomor Pembayaran</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('incomes'))
                        <a href="{{ route('incomes.index') }}" class="nav-link {{ request()->routeIs('incomes.*') ? 'active' : '' }}">Pemasukan</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('expenses'))
                        <a href="{{ route('expenses.index') }}" class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">Pengeluaran</a>
                    @endif
                    @if($role === 'owner' && auth()->user()->canAccessMenu('finance-analysis'))
                        <a href="{{ route('finance-analysis.index') }}" class="nav-link {{ request()->routeIs('finance-analysis.*') ? 'active' : '' }}">Analisis Keuangan</a>
                    @endif
                    @if($role === 'owner')
                        <a href="{{ route('owner-accounts.create') }}" class="nav-link {{ request()->routeIs('owner-accounts.create') ? 'active' : '' }}">Tambahkan Akun User</a>
                    @endif
                @endif
                @if($role === 'owner' || $role === 'admin')
                    @if(auth()->user()->canAccessMenu('reports'))
                        <div class="nav-section">Laporan</div>
                        <a href="{{ route('reports.rooms') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">Laporan</a>
                    @endif
                @endif

                @if(in_array(auth()->user()->role, ['owner', 'admin']))
                    @include('layouts.partials._system-date-menu')
                @endif

                @if($role === 'owner' || $role === 'admin')
                    <div class="nav-section">Pengaturan</div>
                    @if($role === 'owner')
                        <a href="{{ route('owner-accounts.index') }}" class="nav-link {{ request()->routeIs('owner-accounts.index', 'owner-accounts.edit') ? 'active' : '' }}">Kelola Akun Admin/Penyewa</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('users'))
                        <a href="{{ route('users.create') }}" class="nav-link {{ request()->routeIs('users.create') ? 'active' : '' }}">Buat Akun</a>
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.index', 'users.edit', 'users.access.*') ? 'active' : '' }}">Pengguna</a>
                    @endif
                    <a href="{{ route('my-access') }}" class="nav-link {{ request()->routeIs('my-access') ? 'active' : '' }}">Hak Akses Saya</a>
                @endif

                @if($role === 'programmer')
                    <div class="nav-section">Registrasi Akun</div>
                    @if(auth()->user()->canAccessMenu('registration-codes'))
                        <a href="{{ route('registration-codes.index') }}" class="nav-link {{ request()->routeIs('registration-codes.*') ? 'active' : '' }}">Registrasi</a>
                    @endif
                    @if(auth()->user()->canAccessMenu('users'))
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">Pengguna</a>
                    @endif
                    <div class="nav-section">Pengaturan</div>
                    <a href="{{ route('my-access') }}" class="nav-link {{ request()->routeIs('my-access') ? 'active' : '' }}">Hak Akses Saya</a>
                @endif

                @if(!in_array($role, ['owner', 'admin', 'programmer']))
                    <div class="nav-section">Data Penyewa</div>
                    <a href="{{ route('tenants.create') }}" class="nav-link {{ request()->routeIs('tenants.create') || request()->routeIs('tenants.edit') ? 'active' : '' }}">Data Penyewa Saya</a>
                    <div class="nav-section">Pengaturan</div>
                    <a href="{{ route('my-access') }}" class="nav-link {{ request()->routeIs('my-access') ? 'active' : '' }}">Hak Akses Saya</a>
                @endif
            </nav>
        </aside>

        <div class="main-wrapper d-flex flex-column min-vh-100">
            <header class="navbar navbar-expand bg-white shadow-sm sticky-top px-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none" onclick="openSidebar()">
                    <i class="bi"></i>
                    <span class="navbar-toggler-icon"></span>
                </button>
                <span class="navbar-brand mb-0 h6 text-dark d-lg-none ms-2">Kos Management</span>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <span class="text-muted small d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            {{ auth()->user()->name }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @php $switcherAccounts = \App\Support\AccountSwitcher::all(); @endphp
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">Profil Saya</a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <h6 class="dropdown-header">Ganti Akun</h6>
                            </li>
                            @forelse($switcherAccounts as $switchAcct)
                                @if((int) $switchAcct['user_id'] === (int) auth()->id())
                                    @continue
                                @endif
                                <li>
                                    <form method="POST" action="{{ route('switcher.switch') }}" class="dropdown-item p-0">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $switchAcct['user_id'] }}">
                                        <button type="submit" class="btn btn-link w-100 text-start text-decoration-none px-3 py-1 text-dark">
                                            <span class="fw-medium">{{ $switchAcct['name'] }}</span>
                                            <span class="d-block small text-muted">{{ $switchAcct['email'] }}</span>
                                        </button>
                                    </form>
                                </li>
                            @empty
                                <li><span class="dropdown-item-text small text-muted">Belum ada akun tersimpan.</span></li>
                            @endforelse
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="{{ route('switcher.add') }}">+ Tambah Akun Lain</a>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('switcher.remove', [auth()->id()]) }}" class="dropdown-item p-0 border-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link w-100 text-start text-muted text-decoration-none px-3 py-1"
                                        onclick="return confirm('Hapus akun ini dari daftar akun?')">
                                        Lupakan Akun Ini
                                    </button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    Keluar
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="flex-fill p-3 p-md-4">
                @if(\App\Support\SystemDate::active() && in_array(auth()->user()->role, ['owner', 'admin']))
                    <div class="alert alert-warning border-start border-4 border-warning pb-0 mb-3">
                        <p class="mb-2">
                            <strong>Mode uji tanggal aktif:</strong> tanggal sistem
                            <b>{{ \App\Support\SystemDate::now()->translatedFormat('d F Y') }}</b>
                            (waktu nyata {{ \App\Support\SystemDate::realNow()->translatedFormat('d F Y H:i') }}).
                            <a href="{{ route('system-date.edit') }}" class="fw-semibold">Kelola Tanggal Sistem</a>
                        </p>
                    </div>
                @endif
                @php
                    $statusMessages = [
                        'profile-updated' => 'Profil berhasil diperbarui.',
                        'password-updated' => 'Password berhasil diperbarui.',
                        'kos-updated' => 'Kos berhasil diperbarui.',
                        'verification-link-sent' => 'Link verifikasi baru telah dikirim ke email Anda.',
                    ];
                @endphp
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('status') && isset($statusMessages[session('status')]))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-1"></i>{{ $statusMessages[session('status')] }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-x-circle-fill me-1"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Perubahan gagal disimpan. Periksa kembali data berikut:
                        </div>
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="text-center text-muted small py-3 border-top bg-white">
                &copy; {{ date('Y') }} Kos Management System
            </footer>
        </div>

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="d-none">
            @csrf
        </form>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            // Format ribuan (titik) otomatis untuk input nominal uang.
            (function () {
                function formatDigits(value) {
                    var digits = String(value || '').replace(/\D/g, '');
                    digits = digits.replace(/^0+(?=\d)/, '');
                    return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
                }

                function formatRupiah(el) {
                    el.value = formatDigits(el.value);
                }

                // Nilai awal dari database bisa berbentuk desimal (mis. "800000.00").
                function formatInitial(el) {
                    var raw = String(el.value || '').trim();
                    if (raw === '') return;
                    if (/^\d+\.\d{1,2}$/.test(raw)) {
                        el.value = formatDigits(String(Math.round(parseFloat(raw))));
                    } else {
                        el.value = formatDigits(raw);
                    }
                }

                document.querySelectorAll('[data-currency]').forEach(function (el) {
                    formatInitial(el);
                    el.addEventListener('input', function () { formatRupiah(el); });
                });

                // Kirim angka murni (tanpa titik) saat form disubmit.
                document.querySelectorAll('form').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        form.querySelectorAll('[data-currency]').forEach(function (el) {
                            el.value = String(el.value || '').replace(/\D/g, '');
                        });
                    });
                });
            })();

            // Notifikasi sukses hilang otomatis setelah 5 detik.
            document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (el) {
                setTimeout(function () {
                    if (window.bootstrap && bootstrap.Alert) {
                        bootstrap.Alert.getOrCreateInstance(el).close();
                    }
                }, 5000);
            });
        </script>
        <script>
            function openSidebar() {
                document.getElementById('mobileSidebar').classList.add('show');
                document.getElementById('sidebarBackdrop').classList.add('show');
            }
            function closeSidebar() {
                document.getElementById('mobileSidebar').classList.remove('show');
                document.getElementById('sidebarBackdrop').classList.remove('show');
            }
        </script>
    </body>
</html>

