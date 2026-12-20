<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PosyanduKu') - PosyanduKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/posyanduku.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<header class="topbar d-flex justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2">
        <button type="button" id="pkSidebarToggle" class="btn btn-sm btn-outline-secondary btn-icon d-lg-none" aria-label="Buka menu navigasi" title="Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <a class="brand" href="{{ url('/') }}">
            <x-logo size="2.25rem" />
            <span>PosyanduKu</span>
        </a>
    </div>
    <div class="d-flex align-items-center gap-2 gap-sm-3">
        <div class="user-chip">
            <span class="avatar teal">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</span>
            <div class="d-none d-sm-block">
                <strong class="d-block lh-sm">{{ auth()->user()->nama }}</strong>
                <small>{{ str_replace('_', ' ', auth()->user()->role) }}</small>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST" class="mb-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-primary pk-btn pk-btn-outline pk-btn-sm">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-sm-inline">Keluar</span>
            </button>
        </form>
    </div>
</header>

<div id="pkDrawerBackdrop" class="pk-drawer-backdrop"></div>

<div class="container-fluid">
    <div class="row">
        <nav id="pkSidebar" class="col-lg-2 sidebar" aria-label="Navigasi utama">
            <div class="d-flex justify-content-between align-items-center mb-3 d-lg-none pb-2 border-bottom" style="border-color: var(--pk-line) !important;">
                <span class="fw-bold text-primary d-inline-flex align-items-center gap-2">
                    <x-logo size="1.8rem" /> PosyanduKu
                </span>
                <button type="button" id="pkSidebarClose" class="btn btn-sm btn-outline-secondary btn-icon" aria-label="Tutup menu">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <ul class="nav flex-column gap-1">
                {{-- Menu dimuat otomatis dari resources/views/layouts/menu/*.blade.php (satu file per fitur) --}}
                @foreach (glob(resource_path('views/layouts/menu/*.blade.php')) as $menu)
                    @include('layouts.menu.'.basename($menu, '.blade.php'))
                @endforeach
                @include('layouts.partials.sidebar-users')
            </ul>
        </nav>

        <main class="col-12 col-lg-10 p-3 p-lg-4 min-w-0">
            <x-toast type="success" :message="session('success')" />
            <x-toast type="error" :message="session('error')" />
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Drawer sidebar responsif (< lg)
    const sidebar = document.getElementById('pkSidebar');
    const backdrop = document.getElementById('pkDrawerBackdrop');
    const toggleBtn = document.getElementById('pkSidebarToggle');
    const closeBtn = document.getElementById('pkSidebarClose');

    const closeDrawer = () => {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
    };

    toggleBtn?.addEventListener('click', () => {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');
    });
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeDrawer();
    });

    // Anti double-submit pada form mutasi data (menghormati onsubmit confirm yang dibatalkan)
    document.querySelectorAll('form').forEach((form) => {
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const submitter = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
            if (!submitter || submitter.disabled) return;

            submitter.disabled = true;
            submitter.classList.add('is-submitting');
            if (submitter.dataset.pkLoadingText) {
                const label = submitter.querySelector('.pk-btn-label');
                if (label) {
                    label.textContent = submitter.dataset.pkLoadingText;
                }
            }
        });
    });
});
</script>
@stack('scripts')
</body>
</html>
