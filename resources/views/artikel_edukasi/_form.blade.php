@php
    $a = $artikel ?? null;
    $status = old('status', $a?->status);
@endphp
<div class="form-section"><span class="ico"><i class="bi bi-journal-text"></i></span> Informasi Artikel</div>
<div class="row g-3 mb-4 pb-2 border-bottom">
    <div class="col-12">
        <label class="form-label">Judul</label>
        <input type="text" name="judul" value="{{ old('judul', $a?->judul) }}" maxlength="150" placeholder="contoh: Memulai MPASI di Usia 6 Bulan"
               class="form-control @error('judul') is-invalid @enderror">
        @error('judul') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Kategori</label>
        <select name="kategori" class="form-select @error('kategori') is-invalid @enderror">
            <option value="">-- Pilih --</option>
            @foreach (\App\Models\ArtikelEdukasi::KATEGORI as $kunci => $label)
                <option value="{{ $kunci }}" @selected(old('kategori', $a?->kategori) === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
        @error('kategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Ringkasan (opsional)</label>
        <input type="text" name="ringkasan" value="{{ old('ringkasan', $a?->ringkasan) }}" maxlength="255" placeholder="Satu atau dua kalimat pembuka"
               class="form-control @error('ringkasan') is-invalid @enderror">
        @error('ringkasan') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Tampil di daftar artikel. Bila kosong, diambil dari awal isi.</div>
    </div>
</div>

<div class="form-section"><span class="ico"><i class="bi bi-card-text"></i></span> Isi Artikel</div>
<div class="row g-3 mb-4 pb-2 border-bottom">
    <div class="col-12">
        <label class="form-label">Isi artikel</label>
        <textarea name="isi" rows="14" class="form-control @error('isi') is-invalid @enderror">{{ old('isi', $a?->isi) }}</textarea>
        @error('isi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">
            Pisahkan paragraf dengan satu baris kosong. Awali baris dengan <code>## </code> untuk subjudul dan dengan <code>- </code> untuk butir daftar.
        </div>
    </div>
</div>

<div class="form-section"><span class="ico"><i class="bi bi-send"></i></span> Penerbitan</div>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Tanggal dan jam publikasi (WIB)</label>
        <input type="datetime-local" name="tanggal_publikasi" value="{{ old('tanggal_publikasi', $a?->tanggal_publikasi?->format('Y-m-d\TH:i')) }}"
               class="form-control @error('tanggal_publikasi') is-invalid @enderror">
        @error('tanggal_publikasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Kosongkan untuk memakai waktu sekarang saat dipublikasikan.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="draft" @selected($status === 'draft')>Draft (belum terlihat oleh orang tua)</option>
            <option value="dipublikasikan" @selected($status === 'dipublikasikan')>Dipublikasikan</option>
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
