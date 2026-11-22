@if (auth()->user()->role === 'admin')
    <li class="menu-title">Gizi & MPASI</li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('menu-mpasi.*') ? 'active' : '' }}" href="{{ route('menu-mpasi.index') }}"><i class="bi bi-egg-fried"></i> Menu MPASI</a>
    </li>
@endif

@if (in_array(auth()->user()->role, ['admin', 'kader']))
    @if (auth()->user()->role !== 'admin')
        <li class="menu-title">Pelayanan</li>
    @endif
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('pengukuran.*') ? 'active' : '' }}" href="{{ route('pengukuran.index') }}"><i class="bi bi-activity"></i> Pengukuran Gizi</a>
    </li>
@endif
