<div class="nav-section">Uji Coba</div>
<a href="{{ route('system-date.edit') }}" class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('system-date.*') ? 'active' : '' }}">
    <span>Tanggal Sistem</span>
    @if(\App\Support\SystemDate::active())
        <span class="badge bg-warning text-dark flex-shrink-0">{{ \App\Support\SystemDate::now()->format('d/m') }}</span>
    @endif
</a>