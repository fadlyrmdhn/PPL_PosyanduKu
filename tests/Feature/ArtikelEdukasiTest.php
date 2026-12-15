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

    // ---------------------------------------------------------------- akses

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('artikel-edukasi.index'))->assertRedirect(route('login'));
    }

    public function test_semua_peran_dapat_membuka_daftar_artikel(): void
    {
        foreach (['admin', 'kader', 'orang_tua'] as $role) {
            $this->actingAs($this->akun($role))->get(route('artikel-edukasi.index'))->assertOk()->assertSee('Artikel Edukasi');
        }
    }

    public function test_orang_tua_hanya_melihat_artikel_terbit_dan_tanpa_tombol_kelola(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Sudah Terbit']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Masih Draft']);

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.index'))
            ->assertOk()->assertSee('Sudah Terbit')->assertDontSee('Masih Draft')
            ->assertDontSee('Tambah Artikel')->assertDontSee('Dibaca');
    }

    public function test_detail_draft_ditolak_untuk_orang_tua_tetapi_boleh_untuk_pengelola(): void
    {
        $terbit = ArtikelEdukasi::factory()->create();
        $draft = ArtikelEdukasi::factory()->draft()->create();

        $this->actingAs($this->akun('orang_tua'));
        $this->get(route('artikel-edukasi.show', $terbit))->assertOk();
        $this->get(route('artikel-edukasi.show', $draft))->assertForbidden();

        foreach (['admin', 'kader'] as $role) {
            $this->actingAs($this->akun($role))->get(route('artikel-edukasi.show', $draft))->assertOk();
        }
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

    // ------------------------------------------- pencarian, filter, urutan

    public function test_pencarian_dengan_parameter_q_pada_judul_ringkasan_dan_isi(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Imunisasi Campak', 'ringkasan' => 'xx', 'isi' => 'isi biasa saja untuk artikel']);
        ArtikelEdukasi::factory()->create(['judul' => 'Penyuluhan Gizi', 'ringkasan' => 'tentang vitamin kapsul', 'isi' => 'isi biasa saja untuk artikel']);
        ArtikelEdukasi::factory()->create(['judul' => 'Cuci Tangan', 'ringkasan' => 'xx', 'isi' => 'gunakan sabun dan air mengalir']);
        $this->actingAs($this->akun('orang_tua'));

        $this->get(route('artikel-edukasi.index', ['q' => 'Campak']))->assertSee('Imunisasi Campak')->assertDontSee('Penyuluhan Gizi')->assertDontSee('Cuci Tangan');
        $this->get(route('artikel-edukasi.index', ['q' => 'vitamin']))->assertSee('Penyuluhan Gizi')->assertDontSee('Imunisasi Campak');
        $this->get(route('artikel-edukasi.index', ['q' => 'sabun']))->assertSee('Cuci Tangan')->assertDontSee('Penyuluhan Gizi');
    }

    public function test_filter_kategori(): void
    {
        ArtikelEdukasi::factory()->kategori('mpasi')->create(['judul' => 'Artikel MPASI']);
        ArtikelEdukasi::factory()->kategori('imunisasi')->create(['judul' => 'Artikel Imunisasi']);

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.index', ['kategori' => 'mpasi']))
            ->assertSee('Artikel MPASI')->assertDontSee('Artikel Imunisasi');
    }

    public function test_nilai_filter_tidak_dikenal_diabaikan_tanpa_error(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Tetap Tampil']);
        $this->actingAs($this->akun('admin'));

        $this->get(route('artikel-edukasi.index', ['kategori' => 'ngawur', 'status' => 'ngawur']))->assertOk()->assertSee('Tetap Tampil');
        $this->get(route('artikel-edukasi.index', ['kategori' => ['a'], 'q' => ['b'], 'status' => ['c']]))->assertOk()->assertSee('Tetap Tampil');
    }

    public function test_urutan_terbaru_di_atas_dan_draft_paling_atas_bagi_pengelola(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Judul Lama', 'tanggal_publikasi' => '2026-10-01 08:00:00']);
        ArtikelEdukasi::factory()->create(['judul' => 'Judul Baru', 'tanggal_publikasi' => '2026-11-10 08:00:00']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Judul Konsep']);

        $this->actingAs($this->akun('admin'))->get(route('artikel-edukasi.index'))
            ->assertSeeInOrder(['Judul Konsep', 'Judul Baru', 'Judul Lama']);
    }

    // ------------------------------------------------------------ tampilan

    public function test_tanggal_publikasi_ditampilkan_format_dmy_dan_jam_wib_untuk_pengelola(): void
    {
        $a = ArtikelEdukasi::factory()->create(['tanggal_publikasi' => '2026-11-04 08:30:00']);

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.show', $a))
            ->assertSee('04-11-2026')->assertDontSee('08:30 WIB');
        $this->actingAs($this->akun('admin'))->get(route('artikel-edukasi.show', $a))
            ->assertSee('04-11-2026 08:30 WIB');
    }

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

    public function test_detail_menampilkan_struktur_isi_dan_catatan_tenaga_kesehatan(): void
    {
        $a = ArtikelEdukasi::factory()->create([
            'judul' => 'Struktur Isi',
            'ringkasan' => 'Ringkasan tampil di detail',
            'isi' => "Paragraf pembuka.\n\n## Bagian Dua\n- Butir satu\n- Butir dua",
        ]);

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.show', $a))
            ->assertOk()->assertSee('Ringkasan tampil di detail')->assertSee('Paragraf pembuka.')
            ->assertSee('<h6 class="fw-semibold mt-4 mb-2">Bagian Dua</h6>', false)
            ->assertSee('<li>Butir satu</li>', false)->assertSee('<li>Butir dua</li>', false)
            ->assertSee('tidak menggantikan pemeriksaan atau saran tenaga kesehatan');
    }

    public function test_judul_ringkasan_dan_isi_dilindungi_dari_xss(): void
    {
        $a = ArtikelEdukasi::factory()->create([
            'judul' => '<script>alert(1)</script>',
            'ringkasan' => '<b>ringkas</b>',
            'isi' => "<img src=x onerror=alert(1)>\n\n## <u>sub</u>\n- <i>butir</i>",
        ]);
        $this->actingAs($this->akun('orang_tua'));

        $this->get(route('artikel-edukasi.show', $a))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>ringkas</b>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)->assertDontSee('<u>sub</u>', false)
            ->assertDontSee('<i>butir</i>', false)->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);

        $this->get(route('artikel-edukasi.index'))->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>ringkas</b>', false);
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

    // ------------------------------------------------------ integrasi main

    public function test_menu_artikel_muncul_di_semua_peran_tanpa_menghilangkan_menu_lain(): void
    {
        $linkArtikel = 'href="'.route('artikel-edukasi.index').'"';
        $linkPengumuman = 'href="'.route('pengumuman.index').'"';
        $linkStok = 'href="'.route('stok-vitamin-obat.index').'"';

        $this->actingAs($this->akun('admin'))->get(route('dashboard.admin'))
            ->assertOk()->assertSee($linkArtikel, false)->assertSee($linkPengumuman, false)->assertSee($linkStok, false);

        $this->actingAs($this->akun('kader'))->get(route('dashboard.kader'))
            ->assertOk()->assertSee($linkArtikel, false)->assertSee($linkPengumuman, false)->assertDontSee($linkStok, false);

        $this->actingAs($this->akun('orang_tua'))->get(route('dashboard.orang-tua'))
            ->assertOk()->assertSee($linkArtikel, false)->assertSee($linkPengumuman, false)->assertDontSee($linkStok, false);
    }
}
