@if (auth()->user()->role === 'kader')
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('ibu-hamil.*') ? 'active' : '' }}" href="{{ route('ibu-hamil.index') }}">
            <i class="bi bi-heart-pulse"></i> Data Ibu Hamil
        </a>
    </li>
@endif
