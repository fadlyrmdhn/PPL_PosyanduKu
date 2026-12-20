<div class="row g-3">

    <div class="col-md-6">
        <label for="id_unit" class="form-label">
            Unit Posyandu <span class="text-danger">*</span>
        </label>

        <select name="id_unit" id="id_unit"
                class="form-select @error('id_unit') is-invalid @enderror"
                required>
            <option value="">Pilih unit Posyandu</option>

            @foreach ($units as $unit)
                <option value="{{ $unit->id }}"
                    @selected(old('id_unit', $laporanBulanan->id_unit ?? '') == $unit->id)>
                    {{ $unit->nama_pos }} ({{ $unit->rw_dusun }})
                </option>
            @endforeach
        </select>

        @error('id_unit')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label for="bulan" class="form-label">
            Bulan <span class="text-danger">*</span>
        </label>

        @php
            $namaBulan = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];
        @endphp

        <select name="bulan" id="bulan"
                class="form-select @error('bulan') is-invalid @enderror"
                required>
            <option value="">Pilih bulan</option>

            @foreach ($namaBulan as $angka => $nama)
                <option value="{{ $angka }}"
                    @selected(old('bulan', $laporanBulanan->bulan ?? now()->month) == $angka)>
                    {{ $nama }}
                </option>
            @endforeach
        </select>

        @error('bulan')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label for="tahun" class="form-label">
            Tahun <span class="text-danger">*</span>
        </label>

        <input type="number" name="tahun" id="tahun"
               min="2000" max="{{ now()->year }}"
               value="{{ old('tahun', $laporanBulanan->tahun ?? now()->year) }}"
               class="form-control @error('tahun') is-invalid @enderror"
               required>

        @error('tahun')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="jumlah_balita_hadir" class="form-label">
            Jumlah Balita Hadir <span class="text-danger">*</span>
        </label>

        <input type="number" min="0"
               name="jumlah_balita_hadir"
               id="jumlah_balita_hadir"
               value="{{ old('jumlah_balita_hadir', $laporanBulanan->jumlah_balita_hadir ?? '') }}"
               class="form-control @error('jumlah_balita_hadir') is-invalid @enderror"
               required>

        @error('jumlah_balita_hadir')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="jumlah_balita_ditimbang" class="form-label">
            Jumlah Balita Ditimbang <span class="text-danger">*</span>
        </label>

        <input type="number" min="0"
               name="jumlah_balita_ditimbang"
               id="jumlah_balita_ditimbang"
               value="{{ old('jumlah_balita_ditimbang', $laporanBulanan->jumlah_balita_ditimbang ?? '') }}"
               class="form-control @error('jumlah_balita_ditimbang') is-invalid @enderror"
               required>

        @error('jumlah_balita_ditimbang')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <div class="form-text">
            Jumlah ditimbang tidak boleh melebihi jumlah hadir.
        </div>
    </div>

    <div class="col-12">
        <label for="catatan" class="form-label">Catatan</label>

        <textarea name="catatan" id="catatan" rows="4"
                  class="form-control @error('catatan') is-invalid @enderror"
                  placeholder="Catatan tambahan (opsional)">{{ old('catatan', $laporanBulanan->catatan ?? '') }}</textarea>

        @error('catatan')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Simpan
    </button>

    <a href="{{ route('laporan-bulanan.index') }}"
       class="btn btn-outline-secondary">
        Batal
    </a>
</div>
