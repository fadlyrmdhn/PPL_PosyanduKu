@php $p = $pengukuran ?? null; @endphp

<div class="form-section"><span class="ico"><i class="bi bi-emoji-smile"></i></span> Identitas &amp; Tanggal Ukur</div>
<div class="row g-3 mb-4 pb-2 border-bottom">
    <div class="col-md-6">
        <label class="form-label">Balita <span class="text-danger">*</span></label>
        @if ($p)
            <input type="text" value="{{ $p->balita?->nama ?? '-' }}" class="form-control bg-light" disabled>
            <input type="hidden" name="id_balita" value="{{ $p->id_balita }}">
        @else
            <select name="id_balita" class="form-select @error('id_balita') is-invalid @enderror" required>
                <option value="">-- Pilih Balita --</option>
                @foreach ($balitaList as $b)
                    <option value="{{ $b->id }}" @selected(old('id_balita', optional($balitaPilih ?? null)->id) == $b->id)>
                        {{ $b->nama }} — lahir {{ $b->tanggal_lahir->format('d M Y') }}
                    </option>
                @endforeach
            </select>
            @error('id_balita') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @endif
    </div>
    <div class="col-md-6">
        <label class="form-label">Tanggal Ukur <span class="text-danger">*</span></label>
        <input type="date" name="tanggal_ukur"
               value="{{ old('tanggal_ukur', $p?->tanggal_ukur?->format('Y-m-d')) }}"
               max="{{ now()->format('Y-m-d') }}"
               class="form-control @error('tanggal_ukur') is-invalid @enderror" required>
        @error('tanggal_ukur') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="form-section"><span class="ico"><i class="bi bi-rulers"></i></span> Pengukuran Antropometri</div>
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
        <input type="number" name="berat_badan" step="0.01" min="0.1" max="100"
               value="{{ old('berat_badan', $p?->berat_badan) }}"
               class="form-control @error('berat_badan') is-invalid @enderror" required>
        @error('berat_badan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Tinggi/Panjang Badan (cm) <span class="text-danger">*</span></label>
        <input type="number" name="tinggi_badan" step="0.1" min="1" max="250"
               value="{{ old('tinggi_badan', $p?->tinggi_badan) }}"
               class="form-control @error('tinggi_badan') is-invalid @enderror" required>
        @error('tinggi_badan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Cara Ukur <span class="text-danger">*</span></label>
        <select name="cara_ukur" class="form-select @error('cara_ukur') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            <option value="terlentang" @selected(old('cara_ukur', $p?->cara_ukur) == 'terlentang')>
                Terlentang (panjang badan, &lt; 24 bln)
            </option>
            <option value="berdiri" @selected(old('cara_ukur', $p?->cara_ukur) == 'berdiri')>
                Berdiri (tinggi badan, ≥ 24 bln)
            </option>
        </select>
        @error('cara_ukur') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Lingkar Kepala (cm)</label>
        <input type="number" name="lingkar_kepala" step="0.1" min="1" max="100"
               value="{{ old('lingkar_kepala', $p?->lingkar_kepala) }}"
               class="form-control @error('lingkar_kepala') is-invalid @enderror">
        @error('lingkar_kepala') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">LiLA (cm)</label>
        <input type="number" name="lila" step="0.1" min="1" max="50"
               value="{{ old('lila', $p?->lila) }}"
               class="form-control @error('lila') is-invalid @enderror">
        @error('lila') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="alert alert-info mt-3 mb-0 small">
    <i class="bi bi-info-circle"></i>
    <span>Usia dalam bulan dan status gizi WHO 2006 akan dihitung otomatis saat menyimpan.</span>
</div>
