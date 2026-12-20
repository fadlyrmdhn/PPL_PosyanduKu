{{-- Menu PBI-14: Pemantauan Perkembangan Anak (Kader saja) --}}
@if (auth()->user()->role === 'kader' && Route::has('perkembangan.index'))
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('perkembangan.*') ? 'active' : '' }}" href="{{ route('perkembangan.index') }}">
            <i class="bi bi-clipboard2-check"></i> Perkembangan Anak
        </a>
    </li>
@endif

