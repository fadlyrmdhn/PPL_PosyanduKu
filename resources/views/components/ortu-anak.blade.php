<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-heart-pulse"></i> Ringkasan Anak &amp; Jadwal Imunisasi</span>
        <a href="{{ route('anak.index') }}" class="btn btn-sm btn-outline-primary">Lihat semua anak</a>
    </div>
    <div class="card-body">
        @if ($anakList->isEmpty())
            <div class="empty py-3">
                <i class="bi bi-person-hearts"></i>
                Belum ada data anak yang terhubung ke akun Anda. Hubungi kader posyandu untuk menautkan data balita.
            </div>
        @else
            <div class="row g-3">
                @foreach ($anakList as $item)
                    @php
                        $balita = $item['balita'];
                        $jadwal = $item['jadwal_berikutnya'];
                    @endphp
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h6 class="mb-0 fw-semibold">{{ $balita->nama }}</h6>
                                        <small class="text-muted">Usia: {{ $item['usia_singkat'] }}</small>
                                    </div>
                                    <span class="pk-badge teal">
                                        {{ $balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </span>
                                </div>

                                @if ($jadwal)
                                    <div class="bg-light rounded-2 p-2 small mt-2">
                                        <div class="text-muted">Jadwal imunisasi berikutnya</div>
                                        <div class="fw-semibold">
                                            <i class="bi bi-calendar-event text-primary"></i>
                                            {{ $jadwal->vaksin?->nama_vaksin ?? 'Vaksin' }} —
                                            {{ $jadwal->tanggal_jadwal->format('d-m-Y') }}
                                        </div>
                                    </div>
                                @else
                                    <div class="bg-light rounded-2 p-2 small text-muted mt-2">
                                        <i class="bi bi-calendar-check"></i> Belum ada jadwal imunisasi terjadwal berikutnya.
                                    </div>
                                @endif
                            </div>

                            <div class="mt-3">
                                <a href="{{ route('anak.imunisasi', $balita) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-syringe"></i> Riwayat Imunisasi
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
