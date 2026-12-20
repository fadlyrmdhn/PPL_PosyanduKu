@php
    $u = $user ?? null;
    $isEdit = $u !== null;
@endphp

<div class="form-section"><span class="ico"><i class="bi bi-person-vcard"></i></span> Informasi Akun</div>
<div class="row g-3 mb-4 pb-2 border-bottom">
    <div class="col-md-6">
        <label class="form-label" for="namaInput">Nama lengkap <span class="text-danger">*</span></label>
        <input id="namaInput" type="text" name="nama" value="{{ old('nama', $u?->nama) }}" maxlength="255"
               class="form-control @error('nama') is-invalid @enderror" required>
        @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="usernameInput">Username <span class="text-danger">*</span></label>
        <input id="usernameInput" type="text" name="username" value="{{ old('username', $u?->username) }}" maxlength="50"
               class="form-control @error('username') is-invalid @enderror" required>
        @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="emailInput">Email <span class="text-danger">*</span></label>
        <input id="emailInput" type="email" name="email" value="{{ old('email', $u?->email) }}" maxlength="255"
               class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="roleSelect">Peran (Role) <span class="text-danger">*</span></label>
        <select id="roleSelect" name="role" class="form-select @error('role') is-invalid @enderror" required>
            <option value="">-- Pilih Peran --</option>
            <option value="admin" @selected(old('role', $u?->role) === 'admin')>Admin</option>
            <option value="kader" @selected(old('role', $u?->role) === 'kader')>Kader Posyandu</option>
            <option value="orang_tua" @selected(old('role', $u?->role) === 'orang_tua')>Orang Tua/Wali</option>
        </select>
        @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="form-section"><span class="ico"><i class="bi bi-shield-lock"></i></span> Keamanan &amp; Kata Sandi</div>
<div class="row g-3 mb-4 pb-2 border-bottom">
    <div class="col-md-6">
        <label class="form-label" for="passwordInput">
            Kata sandi
            @if (! $isEdit)<span class="text-danger">*</span>@else<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>@endif
        </label>
        <input id="passwordInput" type="password" name="password" minlength="8"
               class="form-control @error('password') is-invalid @enderror" @required(! $isEdit)>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="passwordConfirmInput">
            Konfirmasi kata sandi
            @if (! $isEdit)<span class="text-danger">*</span>@endif
        </label>
        <input id="passwordConfirmInput" type="password" name="password_confirmation" minlength="8"
               class="form-control" @required(! $isEdit)>
    </div>
</div>

@if (($kaderList->isNotEmpty()) || ($orangTuaList->isNotEmpty()))
    <div class="form-section"><span class="ico"><i class="bi bi-link-45deg"></i></span> Tautkan Profil (Opsional)</div>
    <div class="row g-3">
        @if ($kaderList->isNotEmpty())
            <div class="col-md-6" id="pkKaderLinkWrap">
                <label class="form-label" for="kaderSelect">Profil Kader</label>
                <select id="kaderSelect" name="kader_id" class="form-select @error('kader_id') is-invalid @enderror">
                    <option value="">-- Tidak ditautkan --</option>
                    @foreach ($kaderList as $k)
                        <option value="{{ $k->id }}" @selected(old('kader_id', $u?->kader?->id) == $k->id)>{{ $k->nama }} ({{ $k->nik }})</option>
                    @endforeach
                </select>
                @error('kader_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        @endif
        @if ($orangTuaList->isNotEmpty())
            <div class="col-md-6" id="pkOrtuLinkWrap">
                <label class="form-label" for="ortuSelect">Profil Orang Tua/Wali</label>
                <select id="ortuSelect" name="orang_tua_id" class="form-select @error('orang_tua_id') is-invalid @enderror">
                    <option value="">-- Tidak ditautkan --</option>
                    @foreach ($orangTuaList as $o)
                        <option value="{{ $o->id }}" @selected(old('orang_tua_id', $u?->orangTua?->id) == $o->id)>{{ $o->nama }} ({{ $o->nik }})</option>
                    @endforeach
                </select>
                @error('orang_tua_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        @endif
    </div>
@endif
