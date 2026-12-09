@php $p = $pemeriksaan ?? null; @endphp

<div class="form-section"><span class="ico"><i class="bi bi-clipboard2-pulse"></i></span> Data Pemeriksaan</div>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Tanggal periksa</label>
        <input type="date" name="tanggal_periksa" max="{{ now()->toDateString() }}"
               value="{{ old('tanggal_periksa', $p?->tanggal_periksa?->format('Y-m-d') ?? now()->toDateString()) }}"
               class="form-control @error('tanggal_periksa') is-invalid @enderror">
        @error('tanggal_periksa') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Usia kandungan (minggu)</label>
        <input type="number" name="usia_kandungan" min="1" max="42"
               value="{{ old('usia_kandungan', $p?->usia_kandungan) }}"
               class="form-control @error('usia_kandungan') is-invalid @enderror">
        @error('usia_kandungan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Berat badan (kg)</label>
        <input type="number" name="berat_badan" step="0.01" min="0.1" max="300"
               value="{{ old('berat_badan', $p?->berat_badan) }}"
               class="form-control @error('berat_badan') is-invalid @enderror">
        @error('berat_badan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Tekanan darah (mmHg)</label>
        <input type="text" name="tekanan_darah" maxlength="10" placeholder="Contoh: 120/80"
               value="{{ old('tekanan_darah', $p?->tekanan_darah) }}"
               class="form-control @error('tekanan_darah') is-invalid @enderror">
        @error('tekanan_darah') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label class="form-label">Keluhan (opsional)</label>
        <textarea name="keluhan" rows="3" class="form-control @error('keluhan') is-invalid @enderror">{{ old('keluhan', $p?->keluhan) }}</textarea>
        @error('keluhan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
