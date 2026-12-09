@php $ibu = $ibuHamil ?? null; @endphp

<div class="form-section"><span class="ico"><i class="bi bi-person-vcard"></i></span> Identitas Ibu Hamil</div>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nama ibu hamil</label>
        <input type="text" name="nama" value="{{ old('nama', $ibu?->nama) }}" maxlength="100"
               class="form-control @error('nama') is-invalid @enderror">
        @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">NIK (16 digit)</label>
        <input type="text" name="nik" value="{{ old('nik', $ibu?->nik) }}" maxlength="16"
               class="form-control @error('nik') is-invalid @enderror">
        @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Unit posyandu</label>
        <select name="id_unit" class="form-select @error('id_unit') is-invalid @enderror">
            <option value="">-- Pilih --</option>
            @foreach ($unit as $u)
                <option value="{{ $u->id }}" @selected(old('id_unit', $ibu?->id_unit) == $u->id)>{{ $u->nama_pos }} ({{ $u->rw_dusun }})</option>
            @endforeach
        </select>
        @error('id_unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Tanggal lahir</label>
        <input type="date" name="tanggal_lahir" max="{{ now()->subDay()->toDateString() }}"
               value="{{ old('tanggal_lahir', $ibu?->tanggal_lahir?->format('Y-m-d')) }}"
               class="form-control @error('tanggal_lahir') is-invalid @enderror">
        @error('tanggal_lahir') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">No. HP (opsional)</label>
        <input type="text" name="no_hp" value="{{ old('no_hp', $ibu?->no_hp) }}" maxlength="20"
               class="form-control @error('no_hp') is-invalid @enderror">
        @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Alamat (opsional)</label>
        <textarea name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $ibu?->alamat) }}</textarea>
        @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
