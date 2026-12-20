<?php

namespace App\Models;

use App\Support\IsiArtikel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class ArtikelEdukasi extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_DIPUBLIKASIKAN = 'dipublikasikan';
    public const STATUS = [self::STATUS_DRAFT, self::STATUS_DIPUBLIKASIKAN];

    /** Peran yang boleh menambah, mengubah, dan menghapus artikel. Orang Tua hanya membaca. */
    public const PENGELOLA = ['admin', 'kader'];

    /** Kategori artikel: kunci => label. */
    public const KATEGORI = [
        'gizi' => 'Gizi dan Nutrisi',
        'mpasi' => 'MPASI',
        'imunisasi' => 'Imunisasi',
        'tumbuh_kembang' => 'Tumbuh Kembang',
        'kesehatan_ibu_anak' => 'Kesehatan Ibu dan Anak',
        'kebersihan' => 'Kebersihan dan PHBS',
    ];

    /** Ikon Bootstrap Icons per kategori. */
    public const IKON = [
        'gizi' => 'bi-apple',
        'mpasi' => 'bi-egg-fried',
        'imunisasi' => 'bi-shield-check',
        'tumbuh_kembang' => 'bi-graph-up-arrow',
        'kesehatan_ibu_anak' => 'bi-heart-pulse',
        'kebersihan' => 'bi-droplet',
    ];

    public const PER_HALAMAN_PENGELOLA = 10;
    public const PER_HALAMAN_PEMBACA = 9;

    protected $table = 'artikel_edukasi';

    protected $fillable = ['id_user', 'judul', 'kategori', 'ringkasan', 'isi', 'status', 'tanggal_publikasi', 'jumlah_dibaca'];

    protected $casts = [
        'tanggal_publikasi' => 'datetime',
        'jumlah_dibaca' => 'integer',
    ];

    /**
     * Waktu sekarang dalam WIB. config/app.php (milik bersama) masih UTC, jadi tanggal publikasi
     * disimpan dan ditampilkan sebagai waktu dinding WIB agar tanggalnya tidak meleset pukul 00.00-07.00.
     */
    public static function sekarang(): Carbon
    {
        return now('Asia/Jakarta');
    }

    /** Apakah pengguna ini boleh mengelola (tambah/ubah/hapus) artikel. */
    public static function dapatDikelola(?User $user): bool
    {
        return $user !== null && in_array($user->role, self::PENGELOLA, true);
    }

    // ---------------------------------------------------------------- relasi

    /** User 1 - 0..* ArtikelEdukasi ("menulis"). */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    // ----------------------------------------------------------------- scope

    /** Hanya yang sudah dipublikasikan (boleh dibaca Orang Tua). */
    public function scopeDipublikasikan(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIPUBLIKASIKAN);
    }

    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        return $query->where('kategori', $kategori);
    }

    /** Cari pada judul, ringkasan, dan isi. */
    public function scopeCari(Builder $query, string $kata): Builder
    {
        return $query->where(function (Builder $w) use ($kata) {
            $w->where('judul', 'like', "%{$kata}%")
                ->orWhere('ringkasan', 'like', "%{$kata}%")
                ->orWhere('isi', 'like', "%{$kata}%");
        });
    }

    /** Terbaru di atas; draft yang belum bertanggal di paling atas agar pengelola melihatnya. */
    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByRaw('tanggal_publikasi IS NULL DESC, tanggal_publikasi DESC, id DESC');
    }

    /**
     * Penyaringan daftar: Orang Tua hanya melihat yang dipublikasikan; filter status hanya untuk
     * pengelola. Kategori/status kosong (null) dan kata kosong diabaikan.
     */
    public function scopeTersaring(Builder $query, bool $pengelola, ?string $kategori, ?string $status, string $kata): Builder
    {
        if (! $pengelola) {
            $query->dipublikasikan();
        }

        if ($kategori !== null) {
            $query->kategori($kategori);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $kata !== '' ? $query->cari($kata) : $query;
    }

    /** Daftar artikel terurut terbaru untuk halaman index (Hide Delegate dari controller). */
    public static function daftar(bool $pengelola, ?string $kategori, ?string $status, string $kata): LengthAwarePaginator
    {
        return static::with('penulis')
            ->tersaring($pengelola, $kategori, $status, $kata)
            ->terbaru()
            ->paginate($pengelola ? self::PER_HALAMAN_PENGELOLA : self::PER_HALAMAN_PEMBACA);
    }

    /**
     * Jumlah artikel untuk kartu ringkasan pengelola.
     *
     * @return array<string, int>
     */
    public static function ringkasanStatus(): array
    {
        return [
            'total' => static::count(),
            'terbit' => static::dipublikasikan()->count(),
            'draft' => static::where('status', self::STATUS_DRAFT)->count(),
        ];
    }

    /** Paling banyak dibaca lebih dulu. */
    public function scopeTerpopuler(Builder $query): Builder
    {
        return $query->orderByDesc('jumlah_dibaca')->orderByDesc('id');
    }

    // ---------------------------------------------------------------- status

    public function isDipublikasikan(): bool
    {
        return $this->status === self::STATUS_DIPUBLIKASIKAN;
    }

    /** Mengubah status menjadi dipublikasikan dan mengisi tanggal publikasi bila masih kosong. */
    public function publikasikan(): static
    {
        $this->status = self::STATUS_DIPUBLIKASIKAN;
        $this->tanggal_publikasi ??= static::sekarang();
        $this->save();

        return $this;
    }

    /** Menarik artikel dari orang tua. Tanggal publikasi dipertahankan bila nanti diterbitkan lagi. */
    public function jadikanDraft(): static
    {
        $this->status = self::STATUS_DRAFT;
        $this->save();

        return $this;
    }

    // ------------------------------------------------------------ tampilan

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->kategori] ?? Str::headline((string) $this->kategori);
    }

    public function kategoriIkon(): string
    {
        return self::IKON[$this->kategori] ?? 'bi-journal-text';
    }

    /** Tanggal publikasi untuk tampilan: d-m-Y (opsional dengan jam WIB), atau "-" bila belum terbit. */
    public function tanggalPublikasiLabel(bool $denganJam = false): string
    {
        if (! $this->tanggal_publikasi) {
            return '-';
        }

        return $denganJam
            ? $this->tanggal_publikasi->format('d-m-Y H:i').' WIB'
            : $this->tanggal_publikasi->format('d-m-Y');
    }

    /** Tampilan isi (ringkasan, waktu baca, bagian) dipisahkan ke kelas IsiArtikel. */
    public function isiArtikel(): IsiArtikel
    {
        return new IsiArtikel((string) $this->isi, $this->ringkasan);
    }

    /** Artikel terbit lain pada kategori yang sama (untuk bagian "Artikel Terkait"). */
    public function terkait(int $batas = 3)
    {
        return static::dipublikasikan()
            ->kategori($this->kategori)
            ->whereKeyNot($this->getKey())
            ->terbaru()
            ->limit($batas)
            ->get();
    }
}
