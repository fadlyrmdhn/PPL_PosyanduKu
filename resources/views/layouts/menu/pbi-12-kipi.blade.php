{{-- Menu PBI-12: Data KIPI (Kejadian Ikutan Pasca Imunisasi) --}}
@if (auth()->user()->role === 'kader')
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('kipi.*') ? 'active' : '' }}" href="{{ route('kipi.index') }}">
            <i class="bi bi-exclamation-triangle"></i> Data KIPI
        </a>
    </li>
@endif
