@php $menu = $menu ?? null; @endphp

<div class="form-section"><span class="ico"><i class="bi bi-egg-fried"></i></span> Informasi Menu</div>
<div class="row g-3 mb-4 pb-2 border-bottom">
    <div class="col-md-6">
        <label class="form-label">Nama Menu <span class="text-danger">*</span></label>
        <input type="text" name="nama_menu" value="{{ old('nama_menu', $menu?->nama_menu) }}"
               maxlength="255" class="form-control @error('nama_menu') is-invalid @enderror" required>
        @error('nama_menu') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Usia Minimum (bulan) <span class="text-danger">*</span></label>
        <input type="number" name="usia_min_bulan" value="{{ old('usia_min_bulan', $menu?->usia_min_bulan ?? 6) }}"
               min="0" max="60" class="form-control @error('usia_min_bulan') is-invalid @enderror" required>
        @error('usia_min_bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Usia Maksimum (bulan) <span class="text-danger">*</span></label>
        <input type="number" name="usia_max_bulan" value="{{ old('usia_max_bulan', $menu?->usia_max_bulan ?? 8) }}"
               min="0" max="60" class="form-control @error('usia_max_bulan') is-invalid @enderror" required>
        @error('usia_max_bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="form-section"><span class="ico"><i class="bi bi-journal-text"></i></span> Resep &amp; Kandungan Gizi</div>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Bahan <span class="text-danger">*</span></label>
        <textarea name="bahan" rows="4" class="form-control @error('bahan') is-invalid @enderror" required>{{ old('bahan', $menu?->bahan) }}</textarea>
        @error('bahan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Cara Pembuatan <span class="text-danger">*</span></label>
        <textarea name="cara_pembuatan" rows="4" class="form-control @error('cara_pembuatan') is-invalid @enderror" required>{{ old('cara_pembuatan', $menu?->cara_pembuatan) }}</textarea>
        @error('cara_pembuatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Kandungan Gizi (opsional)</label>
        <textarea name="kandungan_gizi" rows="2" placeholder="Contoh: Energi 150 kkal, Protein 5 g, Lemak 3 g"
                  class="form-control @error('kandungan_gizi') is-invalid @enderror">{{ old('kandungan_gizi', $menu?->kandungan_gizi) }}</textarea>
        @error('kandungan_gizi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Gambar (opsional, maks. 2 MB)</label>
        @if ($menu?->gambar)
            <div class="mb-2">
                <img src="{{ Storage::url($menu->gambar) }}" alt="Gambar menu" class="rounded-3 border" style="max-height: 110px;">
            </div>
        @endif
        <input type="file" name="gambar" accept="image/*" class="form-control @error('gambar') is-invalid @enderror">
        @error('gambar') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
