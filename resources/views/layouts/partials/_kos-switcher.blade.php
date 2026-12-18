{{-- Switcher kos aktif (owner). Variabel $activeKos & $availableKos dibagikan
     oleh middleware ShareKosContext. --}}
@php
    $kosUser = auth()->user();
    $activeKos = $activeKos ?? null;
    $availableKos = $availableKos ?? collect();
@endphp

@if($kosUser && $kosUser->role === 'owner')
    <div class="px-2 pt-3">
        <div class="nav-section px-2 pt-0">Kos Aktif</div>
        <div class="px-2 pb-1">
            <div class="text-white small fw-semibold mb-2">
                {{ $activeKos->name ?? 'Belum ada kos' }}
            </div>
            @if($availableKos->isNotEmpty())
                @foreach($availableKos as $k)
                    @php $isActive = (int) $k->id === (int) ($activeKos->id ?? 0); @endphp
                    @if($isActive)
                        <div class="small text-white fw-semibold py-1">&#9679; {{ $k->name }}</div>
                    @else
                        <form method="POST" action="{{ route('kos.switch', $k->id) }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-link text-secondary text-decoration-none w-100 text-start p-0 py-1">
                                &#9675; {{ $k->name }}
                            </button>
                        </form>
                    @endif
                @endforeach
            @endif
            <a href="{{ route('kos.index') }}" class="btn btn-sm btn-outline-light w-100 mt-2">Kelola Kos</a>
        </div>
    </div>
@endif
