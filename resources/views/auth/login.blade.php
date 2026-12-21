<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - PosyanduKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/posyanduku.css') }}" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
    <div class="login-side">
        <div style="position:relative;z-index:1;max-width:460px">
            <div class="brand text-white mb-4"><x-logo size="3rem" :light="true" /> PosyanduKu</div>
            <h2 class="text-white mb-3">Tumbuh sehat dimulai dari posyandu.</h2>
            <p class="mb-4 opacity-75">Catat data balita, pantau kesehatan ibu hamil, dan jaga jadwal imunisasi dalam satu tempat.</p>
            <div class="feat"><i class="bi bi-emoji-smile"></i> Data balita, ibu hamil, dan orang tua terpusat</div>
            <div class="feat"><i class="bi bi-graph-up-arrow"></i> Pemantauan pertumbuhan, perkembangan, dan gizi</div>
            <div class="feat"><i class="bi bi-shield-check"></i> Akses aman sesuai peran pengguna</div>
        </div>
    </div>
    <div class="login-form">
        <div class="login-card">
            <div class="brand mb-4 d-lg-none"><x-logo size="2.6rem" /> PosyanduKu</div>
            <h3 class="mb-1">Selamat datang</h3>
            <p class="text-muted mb-4">Masuk untuk melanjutkan ke PosyanduKu.</p>
            <div class="card">
                <div class="card-body p-4">
                    <form action="{{ route('login') }}" method="POST" novalidate id="pkLoginForm">
                        @csrf
                        @if ($errors->any())
                            <div class="alert alert-danger py-2 mb-3"><i class="bi bi-exclamation-circle-fill"></i> {{ $errors->first() }}</div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label" for="loginInput">Email atau username</label>
                            <div class="search-wrap">
                                <i class="bi bi-person"></i>
                                <input id="loginInput" type="text" name="login" value="{{ old('login') }}"
                                       class="form-control @error('login') is-invalid @enderror" placeholder="contoh: admin" autofocus>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="passwordInput">Kata sandi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0" style="border-color: #DDD6FE; border-radius: .7rem 0 0 .7rem;">
                                    <i class="bi bi-lock text-muted"></i>
                                </span>
                                <input id="passwordInput" type="password" name="password"
                                       class="form-control border-start-0 border-end-0 @error('password') is-invalid @enderror"
                                       placeholder="Masukkan kata sandi" style="border-radius: 0;">
                                <button type="button" id="pkTogglePwd" class="btn btn-outline-secondary border-start-0"
                                        style="border-color: #DDD6FE !important; border-radius: 0 .7rem .7rem 0;"
                                        aria-label="Tampilkan atau sembunyikan kata sandi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-check mb-4">
                            <input type="checkbox" name="ingat" value="1" class="form-check-input" id="ingat">
                            <label class="form-check-label" for="ingat">Ingat saya</label>
                        </div>
                        <x-button type="submit" variant="primary" size="lg" class="w-100" loadingText="Memproses...">
                            Masuk <i class="bi bi-arrow-right ms-1"></i>
                        </x-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('pkTogglePwd');
    const pwd = document.getElementById('passwordInput');
    toggle?.addEventListener('click', () => {
        if (!pwd) return;
        const isPwd = pwd.type === 'password';
        pwd.type = isPwd ? 'text' : 'password';
        const ico = toggle.querySelector('i');
        if (ico) ico.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
    });

    const form = document.getElementById('pkLoginForm');
    form?.addEventListener('submit', () => {
        const btn = form.querySelector('button[type="submit"]');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('is-submitting');
        }
    });
});
</script>
</body>
</html>
