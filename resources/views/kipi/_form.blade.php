@props(['kipi' => null, 'balitaTerpilih', 'imunisasi'])
<input type="hidden" name="id_balita" value="{{ old('id_balita', $kipi?->id_balita ?? $balitaTerpilih->id) }}">

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Balita</label>
        <input type="text" class="form-control" value="{{ $kipi?->balita->nama ?? $balitaTerpilih->nama }}" disabled>
    </div>

    <div class="col-md-6">
        <label class="form-label">Imunisasi Terkait <span class="text-danger">*</span></label>
        <select name="id_imunisasi" class="form-select @error('id_imunisasi') is-invalid @enderror">
            <option value="">-- Pilih imunisasi --</option>
            @foreach ($imunisasi as $im)
                <option value="{{ $im->id }}"
                    @selected(old('id_imunisasi', $kipi?->id_imunisasi) == $im->id)>
                    {{ $im->vaksin->nama_vaksin }} — {{ $im->tanggal_pemberian->format('d-m-Y') }}{{ $im->dosis_ke ? ' (Dosis ' . $im->dosis_ke . ')' : '' }}
                </option>
            @endforeach
        </select>
        @error('id_imunisasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Jenis Reaksi <span class="text-danger">*</span></label>
        <input type="text" name="jenis_reaksi" maxlength="150"
               value="{{ old('jenis_reaksi', $kipi?->jenis_reaksi) }}"
               placeholder="Contoh: Demam ringan, bengkak di area suntik"
               class="form-control @error('jenis_reaksi') is-invalid @enderror">
        @error('jenis_reaksi')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Tingkat Keparahan <span class="text-danger">*</span></label>
        <select name="tingkat_keparahan" class="form-select @error('tingkat_keparahan') is-invalid @enderror">
            <option value="">-- Pilih --</option>
            @foreach (\App\Models\Kipi::TINGKAT_KEPARAHAN as $opsi)
                <option value="{{ $opsi }}" @selected(old('tingkat_keparahan', $kipi?->tingkat_keparahan) === $opsi)>
                    {{ \App\Models\Kipi::LABEL_KEPARAHAN[$opsi] ?? ucfirst($opsi) }}
                </option>
            @endforeach
        </select>
        @error('tingkat_keparahan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Tanggal Kejadian <span class="text-danger">*</span></label>
        <input type="date" name="tanggal_kejadian" max="{{ date('Y-m-d') }}"
               value="{{ old('tanggal_kejadian', $kipi?->tanggal_kejadian?->format('Y-m-d')) }}"
               class="form-control @error('tanggal_kejadian') is-invalid @enderror">
        @error('tanggal_kejadian')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Tidak boleh sebelum tanggal imunisasi.</div>
    </div>

    <div class="col-12">
        <label class="form-label">Tindak Lanjut <span class="text-danger">*</span></label>
        <textarea name="tindak_lanjut" rows="3"
                  placeholder="Contoh: Kompres hangat, observasi 24 jam, atau rujuk ke puskesmas"
                  class="form-control @error('tindak_lanjut') is-invalid @enderror">{{ old('tindak_lanjut', $kipi?->tindak_lanjut) }}</textarea>
        @error('tindak_lanjut')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
