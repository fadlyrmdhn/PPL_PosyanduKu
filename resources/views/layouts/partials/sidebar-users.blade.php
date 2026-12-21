@if (auth()->user()->role === 'admin' && Route::has('admin.users.index'))
    <li class="menu-title">Pengaturan</li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
            <i class="bi bi-person-gear"></i> Kelola Pengguna
        </a>
    </li>
@endif
