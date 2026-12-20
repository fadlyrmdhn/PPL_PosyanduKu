@props(['perkembangan' => null, 'balitaList', 'balitaTerpilih' => null])
@use('App\Models\PemantauanPerkembangan')

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Balita <span class="text-danger">*</span></label>
        <select name="id_balita" class="form-select @error('id_balita') is-invalid @enderror" {{ $perkembangan ? 'disabled' : '' }}>
            <option value="">-- Pilih balita --</option>
            @foreach ($balitaList as $b)
                <option value="{{ $b->id }}"
                    @selected(old('id_balita', $perkembangan?->id_balita ?? $balitaTerpilih?->id) == $b->id)>
                    {{ $b->nama }} ({{ $b->tanggal_lahir->format('d-m-Y') }})
                </option>
            @endforeach
        </select>
        @if ($perkembangan)
            <input type="hidden" name="id_balita" value="{{ $perkembangan->id_balita }}">
        @endif
        @error('id_balita')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Tanggal Kunjungan <span class="text-danger">*</span></label>
        <input type="date" name="tanggal_kunjungan" max="{{ now()->toDateString() }}"
               value="{{ old('tanggal_kunjungan', $perkembangan?->tanggal_kunjungan?->format('Y-m-d')) }}"
               class="form-control @error('tanggal_kunjungan') is-invalid @enderror">
        @error('tanggal_kunjungan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Aspek Motorik <span class="text-danger">*</span></label>
        <select name="motorik" class="form-select @error('motorik') is-invalid @enderror">
            <option value="">-- Pilih --</option>
            @foreach (PemantauanPerkembangan::LABEL_ASPEK as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('motorik', $perkembangan?->motorik) === $nilai)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('motorik')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Aspek Bahasa <span class="text-danger">*</span></label>
        <select name="bahasa" class="form-select @error('bahasa') is-invalid @enderror">
            <option value="">-- Pilih --</option>
            @foreach (PemantauanPerkembangan::LABEL_ASPEK as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('bahasa', $perkembangan?->bahasa) === $nilai)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('bahasa')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Aspek Sosial <span class="text-danger">*</span></label>
        <select name="sosial" class="form-select @error('sosial') is-invalid @enderror">
            <option value="">-- Pilih --</option>
            @foreach (PemantauanPerkembangan::LABEL_ASPEK as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('sosial', $perkembangan?->sosial) === $nilai)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('sosial')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label">Catatan (opsional)</label>
        <textarea name="catatan" rows="3" class="form-control @error('catatan') is-invalid @enderror"
                  placeholder="Catatan tambahan hasil pemantauan perkembangan...">{{ old('catatan', $perkembangan?->catatan) }}</textarea>
        @error('catatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <div class="text-muted small">
            <i class="bi bi-info-circle"></i> Usia dalam bulan dan interpretasi perkembangan akan dihitung dan ditampilkan otomatis setelah disimpan.
        </div>
    </div>
</div>

