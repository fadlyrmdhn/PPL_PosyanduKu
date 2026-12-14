<?php

namespace Tests\Feature;

use App\Models\ArtikelEdukasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PBI-06 Artikel Edukasi (FR-08). */
class ArtikelEdukasiTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role, array $ubah = []): User
    {
        return User::factory()->role($role)->create($ubah);
    }

    // ------------------------------------------------------------ model dan scope

    public function test_hanya_admin_dan_kader_yang_dapat_mengelola(): void
    {
        $this->assertTrue(ArtikelEdukasi::dapatDikelola($this->akun('admin')));
        $this->assertTrue(ArtikelEdukasi::dapatDikelola($this->akun('kader')));
        $this->assertFalse(ArtikelEdukasi::dapatDikelola($this->akun('orang_tua')));
        $this->assertFalse(ArtikelEdukasi::dapatDikelola(null));
    }

    public function test_scope_dipublikasikan_kategori_dan_cari(): void
    {
        $gizi = ArtikelEdukasi::factory()->kategori('gizi')->create(['judul' => 'Gizi Seimbang', 'isi' => 'isi pertama yang cukup panjang']);
        $mpasi = ArtikelEdukasi::factory()->kategori('mpasi')->draft()->create(['judul' => 'Bubur Pertama', 'isi' => 'isi kedua yang cukup panjang']);

        $this->assertSame([$gizi->id], ArtikelEdukasi::dipublikasikan()->pluck('id')->all());
        $this->assertSame([$mpasi->id], ArtikelEdukasi::kategori('mpasi')->pluck('id')->all());
        $this->assertSame([$mpasi->id], ArtikelEdukasi::cari('bubur')->pluck('id')->all());
        $this->assertSame([], ArtikelEdukasi::cari('tidak-ada')->pluck('id')->all());
    }

    public function test_scope_terpopuler_mengurutkan_dari_jumlah_dibaca_terbanyak(): void
    {
        $sedikit = ArtikelEdukasi::factory()->create(['jumlah_dibaca' => 3]);
        $banyak = ArtikelEdukasi::factory()->create(['jumlah_dibaca' => 90]);
        $sedang = ArtikelEdukasi::factory()->create(['jumlah_dibaca' => 40]);

        $this->assertSame([$banyak->id, $sedang->id, $sedikit->id], ArtikelEdukasi::terpopuler()->pluck('id')->all());
    }

    public function test_terkait_mengambil_artikel_terbit_sekategori_tanpa_dirinya_sendiri(): void
    {
        $utama = ArtikelEdukasi::factory()->kategori('gizi')->create();
        $terbit = ArtikelEdukasi::factory()->kategori('gizi')->create();
        ArtikelEdukasi::factory()->kategori('gizi')->draft()->create();
        ArtikelEdukasi::factory()->kategori('mpasi')->create();

        $this->assertSame([$terbit->id], $utama->terkait()->pluck('id')->all());
    }

    public function test_terkait_dibatasi_tiga_artikel_terbaru(): void
    {
        $utama = ArtikelEdukasi::factory()->kategori('gizi')->create();
        foreach (range(1, 5) as $i) {
            ArtikelEdukasi::factory()->kategori('gizi')->create(['tanggal_publikasi' => "2026-11-0{$i} 08:00:00"]);
        }

        $tanggal = $utama->terkait()->map(fn ($a) => $a->tanggal_publikasi->format('Y-m-d'))->all();

        $this->assertSame(['2026-11-05', '2026-11-04', '2026-11-03'], $tanggal);
    }

    // ----------------------------------------------------------------- CRUD

    public function test_artikel_tetap_ada_saat_akun_penulis_dihapus(): void
    {
        $admin = $this->akun('admin');
        $a = ArtikelEdukasi::factory()->create(['id_user' => $admin->id]);

        $admin->delete();

        $this->assertNull($a->fresh()->id_user);
    }

    // ----------------------------------------------- publikasi dan draft

    public function test_publikasi_mempertahankan_tanggal_yang_sudah_diisi(): void
    {
        $draft = ArtikelEdukasi::factory()->draft()->create(['tanggal_publikasi' => '2026-12-01 09:00:00']);

        $draft->publikasikan();

        $this->assertSame('2026-12-01 09:00', $draft->fresh()->tanggal_publikasi->format('Y-m-d H:i'));
    }

    public function test_artikel_ditarik_lalu_diterbitkan_lagi_mempertahankan_tanggal_awal(): void
    {
        $a = ArtikelEdukasi::factory()->create(['tanggal_publikasi' => '2026-11-10 08:00:00']);

        $a->jadikanDraft();
        $a->publikasikan();

        $this->assertSame('dipublikasikan', $a->fresh()->status);
        $this->assertSame('2026-11-10 08:00', $a->fresh()->tanggal_publikasi->format('Y-m-d H:i'));
    }

    // ------------------------------------------------------------ tampilan

    public function test_waktu_baca_dihitung_dari_jumlah_kata(): void
    {
        $this->assertSame(1, (new ArtikelEdukasi(['isi' => 'cuma sedikit kata']))->waktuBaca());
        $this->assertSame(1, (new ArtikelEdukasi(['isi' => str_repeat('kata ', 200)]))->waktuBaca());
        $this->assertSame(2, (new ArtikelEdukasi(['isi' => str_repeat('kata ', 201)]))->waktuBaca());
        $this->assertSame(3, (new ArtikelEdukasi(['isi' => str_repeat('kata ', 450)]))->waktuBaca());
    }

    public function test_ringkasan_tampil_memakai_ringkasan_atau_awal_isi(): void
    {
        $ada = new ArtikelEdukasi(['ringkasan' => 'Ringkasan buatan pengelola', 'isi' => 'Isi lain yang tidak dipakai']);
        $kosong = new ArtikelEdukasi(['ringkasan' => null, 'isi' => "## Subjudul\n- butir pertama\nIsi artikel yang pendek"]);
        $panjang = new ArtikelEdukasi(['ringkasan' => null, 'isi' => str_repeat('panjang ', 60)]);

        $this->assertSame('Ringkasan buatan pengelola', $ada->ringkasanTampil());
        $this->assertSame('Subjudul butir pertama Isi artikel yang pendek', $kosong->ringkasanTampil());
        // Batas 140 karakter teks ditambah tanda elipsis "...".
        $this->assertLessThanOrEqual(143, mb_strlen($panjang->ringkasanTampil()));
        $this->assertStringEndsWith('...', $panjang->ringkasanTampil());
    }

    public function test_bagian_memecah_isi_menjadi_judul_daftar_dan_paragraf(): void
    {
        $a = new ArtikelEdukasi(['isi' => "Paragraf satu\nbaris dua\n\n## Subjudul\nTeks setelah subjudul\n\n- Butir A\n- Butir B\n* Butir C\n\n\nPenutup"]);

        $this->assertSame([
            ['tipe' => 'paragraf', 'teks' => "Paragraf satu\nbaris dua"],
            ['tipe' => 'judul', 'teks' => 'Subjudul'],
            ['tipe' => 'paragraf', 'teks' => 'Teks setelah subjudul'],
            ['tipe' => 'daftar', 'butir' => ['Butir A', 'Butir B', 'Butir C']],
            ['tipe' => 'paragraf', 'teks' => 'Penutup'],
        ], $a->bagian());
    }

    public function test_bagian_menangani_isi_windows_dan_tanda_strip_biasa(): void
    {
        $a = new ArtikelEdukasi(['isi' => "Suhu -5 derajat\r\n\r\n- Butir\r\n\r\nSelesai"]);

        $this->assertSame([
            ['tipe' => 'paragraf', 'teks' => 'Suhu -5 derajat'],
            ['tipe' => 'daftar', 'butir' => ['Butir']],
            ['tipe' => 'paragraf', 'teks' => 'Selesai'],
        ], $a->bagian());
    }

    public function test_label_dan_ikon_kategori_memiliki_cadangan_untuk_kategori_tak_dikenal(): void
    {
        $a = new ArtikelEdukasi(['kategori' => 'lain_lain']);
        $gizi = new ArtikelEdukasi(['kategori' => 'gizi']);

        $this->assertSame('Lain Lain', $a->kategoriLabel());
        $this->assertSame('bi-journal-text', $a->kategoriIkon());
        $this->assertSame('Gizi dan Nutrisi', $gizi->kategoriLabel());
        $this->assertSame('bi-apple', $gizi->kategoriIkon());
        $this->assertSame(array_keys(ArtikelEdukasi::KATEGORI), array_keys(ArtikelEdukasi::IKON));
    }

    public function test_tanggal_publikasi_kosong_ditampilkan_sebagai_strip(): void
    {
        $this->assertSame('-', (new ArtikelEdukasi)->tanggalPublikasiLabel());
    }
}
