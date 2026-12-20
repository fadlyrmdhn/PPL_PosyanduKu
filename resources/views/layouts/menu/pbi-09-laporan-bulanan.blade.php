@if (auth()->user()->role === 'kader')
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('laporan-bulanan.*') ? 'active' : '' }}"
           href="{{ route('laporan-bulanan.index') }}">
            <i class="bi bi-file-earmark-bar-graph"></i>
            Laporan Bulanan
        </a>
    </li>
@endif
