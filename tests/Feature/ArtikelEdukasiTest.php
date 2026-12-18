<?php

namespace Tests\Feature;

use App\Models\ArtikelEdukasi;
use App\Models\Pengumuman;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\ArtikelEdukasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PBI-06 Artikel Edukasi (FR-08). */
class ArtikelEdukasiTest extends TestCase
{
    use RefreshDatabase;

    private const ISI_VALID = 'Isi artikel edukasi yang cukup panjang untuk lolos validasi.';

    private function akun(string $role, array $ubah = []): User
    {
        return User::factory()->role($role)->create($ubah);
    }

    private function dataValid(array $ubah = []): array
    {
        return $ubah + [
            'judul' => 'Memulai MPASI',
            'kategori' => 'mpasi',
            'ringkasan' => 'Panduan singkat memulai MPASI.',
            'isi' => self::ISI_VALID,
            'tanggal_publikasi' => '2026-11-24T08:30',
            'status' => 'dipublikasikan',
        ];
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

    public function test_admin_dan_kader_melihat_draft_dan_tombol_tambah(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Sudah Terbit']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Masih Draft']);

        foreach (['admin', 'kader'] as $role) {
            $this->actingAs($this->akun($role))->get(route('artikel-edukasi.index'))
                ->assertOk()->assertSee('Sudah Terbit')->assertSee('Masih Draft')->assertSee('Tambah Artikel');
        }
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

    public function test_orang_tua_tidak_dapat_mengelola_artikel(): void
    {
        $draft = ArtikelEdukasi::factory()->draft()->create();

        $this->actingAs($this->akun('orang_tua'));

        $this->get(route('artikel-edukasi.create'))->assertForbidden();
        $this->post(route('artikel-edukasi.store'), $this->dataValid())->assertForbidden();
        $this->get(route('artikel-edukasi.edit', $draft))->assertForbidden();
        $this->put(route('artikel-edukasi.update', $draft), $this->dataValid())->assertForbidden();
        $this->delete(route('artikel-edukasi.destroy', $draft))->assertForbidden();

        $this->assertDatabaseCount('artikel_edukasi', 1);
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_orang_tua_tidak_dapat_mengubah_status_publikasi(): void
    {
        $draft = ArtikelEdukasi::factory()->draft()->create();
        $terbit = ArtikelEdukasi::factory()->create();

        $this->actingAs($this->akun('orang_tua'));

        $this->post(route('artikel-edukasi.publikasikan', $draft))->assertForbidden();
        $this->post(route('artikel-edukasi.jadikan-draft', $terbit))->assertForbidden();

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame('dipublikasikan', $terbit->fresh()->status);
    }

    public function test_admin_dan_kader_dapat_membuka_form_tambah_dan_ubah(): void
    {
        $artikel = ArtikelEdukasi::factory()->create(['judul' => 'Untuk Diubah']);

        foreach (['admin', 'kader'] as $role) {
            $this->actingAs($this->akun($role));
            $this->get(route('artikel-edukasi.create'))->assertOk()->assertSee('Tambah Artikel Edukasi');
            $this->get(route('artikel-edukasi.edit', $artikel))->assertOk()->assertSee('Untuk Diubah');
        }
    }

    // ----------------------------------------------------------------- CRUD

    public function test_admin_dapat_menambah_artikel_lengkap(): void
    {
        $admin = $this->akun('admin');

        $this->actingAs($admin)->post(route('artikel-edukasi.store'), $this->dataValid())
            ->assertRedirect(route('artikel-edukasi.index'))
            ->assertSessionHas('success', 'Data artikel edukasi berhasil ditambahkan.');

        $a = ArtikelEdukasi::firstOrFail();
        $this->assertSame('Memulai MPASI', $a->judul);
        $this->assertSame('mpasi', $a->kategori);
        $this->assertSame('Panduan singkat memulai MPASI.', $a->ringkasan);
        $this->assertSame('dipublikasikan', $a->status);
        $this->assertSame($admin->id, $a->id_user);
        $this->assertSame(0, $a->jumlah_dibaca);
        $this->assertSame('2026-11-24 08:30', $a->tanggal_publikasi->format('Y-m-d H:i'));
    }

    public function test_kader_dapat_menambah_artikel(): void
    {
        $kader = $this->akun('kader');

        $this->actingAs($kader)->post(route('artikel-edukasi.store'), $this->dataValid(['judul' => 'Ditulis Kader']))
            ->assertRedirect(route('artikel-edukasi.index'));

        $this->assertSame($kader->id, ArtikelEdukasi::where('judul', 'Ditulis Kader')->firstOrFail()->id_user);
    }

    public function test_ringkasan_kosong_disimpan_sebagai_null(): void
    {
        $this->actingAs($this->akun('admin'))->post(route('artikel-edukasi.store'), $this->dataValid(['ringkasan' => '   ']));

        $this->assertNull(ArtikelEdukasi::firstOrFail()->ringkasan);
    }

    public function test_tanggal_publikasi_otomatis_memakai_waktu_wib(): void
    {
        // 19.15 UTC tanggal 24 = 02.15 WIB tanggal 25.
        $this->travelTo(Carbon::create(2026, 11, 24, 19, 15, 0, 'UTC'));

        $this->actingAs($this->akun('admin'))
            ->post(route('artikel-edukasi.store'), $this->dataValid(['tanggal_publikasi' => null]));

        $this->assertSame('2026-11-25 02:15', ArtikelEdukasi::firstOrFail()->tanggal_publikasi->format('Y-m-d H:i'));
    }

    public function test_draft_tanpa_tanggal_dibiarkan_kosong(): void
    {
        $this->actingAs($this->akun('admin'))
            ->post(route('artikel-edukasi.store'), $this->dataValid(['status' => 'draft', 'tanggal_publikasi' => null]));

        $a = ArtikelEdukasi::firstOrFail();
        $this->assertSame('draft', $a->status);
        $this->assertNull($a->tanggal_publikasi);
    }

    public function test_judul_isi_kategori_dan_status_wajib_diisi(): void
    {
        $this->actingAs($this->akun('admin'))
            ->post(route('artikel-edukasi.store'), ['judul' => '', 'kategori' => '', 'isi' => '', 'status' => ''])
            ->assertSessionHasErrors(['judul', 'kategori', 'isi', 'status']);

        $this->assertDatabaseCount('artikel_edukasi', 0);
    }

    public function test_batas_dan_format_input_divalidasi(): void
    {
        $this->actingAs($this->akun('admin'))->post(route('artikel-edukasi.store'), $this->dataValid([
            'judul' => str_repeat('a', 151),
            'kategori' => 'ngawur',
            'ringkasan' => str_repeat('b', 256),
            'isi' => 'terlalu pendek',
            'tanggal_publikasi' => 'bukan-tanggal',
            'status' => 'rahasia',
        ]))->assertSessionHasErrors(['judul', 'kategori', 'ringkasan', 'isi', 'tanggal_publikasi', 'status']);

        $this->assertDatabaseCount('artikel_edukasi', 0);
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        $this->actingAs($this->akun('admin'))->post(route('artikel-edukasi.store'), $this->dataValid(['judul' => '']))
            ->assertSessionHasErrors(['judul' => 'Judul artikel wajib diisi.']);
    }

    public function test_admin_dapat_mengubah_artikel_dan_kembali_ke_detail(): void
    {
        $a = ArtikelEdukasi::factory()->draft()->create(['judul' => 'Judul Lama']);

        $this->actingAs($this->akun('admin'))
            ->put(route('artikel-edukasi.update', $a), $this->dataValid(['judul' => 'Judul Baru', 'kategori' => 'gizi']))
            ->assertRedirect(route('artikel-edukasi.show', $a))
            ->assertSessionHas('success', 'Data artikel edukasi berhasil diperbarui.');

        $a->refresh();
        $this->assertSame('Judul Baru', $a->judul);
        $this->assertSame('gizi', $a->kategori);
        $this->assertSame('dipublikasikan', $a->status);
    }

    public function test_pengubahan_tidak_mengganti_penulis_asli(): void
    {
        $penulis = $this->akun('admin');
        $a = ArtikelEdukasi::factory()->create(['id_user' => $penulis->id]);

        $this->actingAs($this->akun('kader'))->put(route('artikel-edukasi.update', $a), $this->dataValid());

        $this->assertSame($penulis->id, $a->fresh()->id_user);
    }

    public function test_admin_dan_kader_dapat_menghapus_artikel(): void
    {
        foreach (['admin', 'kader'] as $role) {
            $a = ArtikelEdukasi::factory()->create();

            $this->actingAs($this->akun($role))->delete(route('artikel-edukasi.destroy', $a))
                ->assertRedirect(route('artikel-edukasi.index'))
                ->assertSessionHas('success', 'Data artikel edukasi berhasil dihapus.');

            $this->assertModelMissing($a);
        }
    }

    public function test_artikel_tetap_ada_saat_akun_penulis_dihapus(): void
    {
        $admin = $this->akun('admin');
        $a = ArtikelEdukasi::factory()->create(['id_user' => $admin->id]);

        $admin->delete();

        $this->assertNull($a->fresh()->id_user);
    }

    // ----------------------------------------------- publikasi dan draft

    public function test_pengelola_dapat_mempublikasikan_draft(): void
    {
        $draft = ArtikelEdukasi::factory()->draft()->create();

        $this->actingAs($this->akun('kader'))->post(route('artikel-edukasi.publikasikan', $draft))
            ->assertRedirect()->assertSessionHas('success', 'Data artikel edukasi berhasil dipublikasikan.');

        $draft->refresh();
        $this->assertSame('dipublikasikan', $draft->status);
        $this->assertNotNull($draft->tanggal_publikasi);
    }

    public function test_publikasi_mempertahankan_tanggal_yang_sudah_diisi(): void
    {
        $draft = ArtikelEdukasi::factory()->draft()->create(['tanggal_publikasi' => '2026-12-01 09:00:00']);

        $draft->publikasikan();

        $this->assertSame('2026-12-01 09:00', $draft->fresh()->tanggal_publikasi->format('Y-m-d H:i'));
    }

    public function test_publikasi_ulang_artikel_terbit_tidak_mengubah_apa_pun(): void
    {
        $a = ArtikelEdukasi::factory()->create(['tanggal_publikasi' => '2026-11-01 08:00:00']);

        $this->actingAs($this->akun('admin'))->post(route('artikel-edukasi.publikasikan', $a))
            ->assertSessionHas('success', 'Artikel sudah dipublikasikan.');

        $this->assertSame('2026-11-01 08:00', $a->fresh()->tanggal_publikasi->format('Y-m-d H:i'));
    }

    public function test_menarik_artikel_menjadi_draft_menyembunyikannya_dari_orang_tua(): void
    {
        $a = ArtikelEdukasi::factory()->create(['judul' => 'Akan Ditarik']);
        $ortu = $this->akun('orang_tua');

        $this->actingAs($ortu)->get(route('artikel-edukasi.index'))->assertSee('Akan Ditarik');

        $this->actingAs($this->akun('admin'))->post(route('artikel-edukasi.jadikan-draft', $a))
            ->assertSessionHas('success', 'Artikel berhasil ditarik menjadi draft.');

        $this->assertSame('draft', $a->fresh()->status);
        $this->actingAs($ortu)->get(route('artikel-edukasi.index'))->assertDontSee('Akan Ditarik');
        $this->get(route('artikel-edukasi.show', $a))->assertForbidden();
    }

    public function test_artikel_ditarik_lalu_diterbitkan_lagi_mempertahankan_tanggal_awal(): void
    {
        $a = ArtikelEdukasi::factory()->create(['tanggal_publikasi' => '2026-11-10 08:00:00']);

        $a->jadikanDraft();
        $a->publikasikan();

        $this->assertSame('dipublikasikan', $a->fresh()->status);
        $this->assertSame('2026-11-10 08:00', $a->fresh()->tanggal_publikasi->format('Y-m-d H:i'));
    }

    public function test_menarik_artikel_yang_sudah_draft_tidak_error(): void
    {
        $draft = ArtikelEdukasi::factory()->draft()->create();

        $this->actingAs($this->akun('admin'))->post(route('artikel-edukasi.jadikan-draft', $draft))
            ->assertSessionHas('success', 'Artikel sudah berstatus draft.');
    }

    // ------------------------------------------------------ penghitung baca

    public function test_pembacaan_orang_tua_menambah_jumlah_dibaca(): void
    {
        $a = ArtikelEdukasi::factory()->create();
        $ortu = $this->akun('orang_tua');

        $this->actingAs($ortu)->get(route('artikel-edukasi.show', $a))->assertOk();
        $this->get(route('artikel-edukasi.show', $a))->assertOk();

        $this->assertSame(2, $a->fresh()->jumlah_dibaca);
    }

    public function test_pratinjau_pengelola_tidak_menambah_jumlah_dibaca(): void
    {
        $a = ArtikelEdukasi::factory()->draft()->create();

        foreach (['admin', 'kader'] as $role) {
            $this->actingAs($this->akun($role))->get(route('artikel-edukasi.show', $a))->assertOk();
        }

        $this->assertSame(0, $a->fresh()->jumlah_dibaca);
    }

    public function test_penghitung_baca_tidak_mengubah_waktu_pembaruan(): void
    {
        $a = ArtikelEdukasi::factory()->create(['updated_at' => '2026-10-01 10:00:00']);

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.show', $a))->assertOk();

        $this->assertSame('2026-10-01 10:00', $a->fresh()->updated_at->format('Y-m-d H:i'));
    }

    public function test_jumlah_dibaca_hanya_tampil_untuk_pengelola(): void
    {
        $a = ArtikelEdukasi::factory()->create(['jumlah_dibaca' => 1234]);

        $this->actingAs($this->akun('admin'))->get(route('artikel-edukasi.show', $a))->assertSee('Dibaca 1.234x');
        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.show', $a))->assertDontSee('Dibaca 1.2');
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

    public function test_filter_status_hanya_berlaku_untuk_pengelola(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Sudah Terbit']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Masih Draft']);

        $this->actingAs($this->akun('kader'))->get(route('artikel-edukasi.index', ['status' => 'draft']))
            ->assertSee('Masih Draft')->assertDontSee('Sudah Terbit');
        $this->actingAs($this->akun('admin'))->get(route('artikel-edukasi.index', ['status' => 'dipublikasikan']))
            ->assertSee('Sudah Terbit')->assertDontSee('Masih Draft');

        // Orang tua mengirim status=draft tetap tidak bisa melihat draft.
        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.index', ['status' => 'draft']))
            ->assertDontSee('Masih Draft');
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

    public function test_paginasi_10_untuk_pengelola_dan_9_untuk_orang_tua(): void
    {
        foreach (range(1, 12) as $i) {
            ArtikelEdukasi::factory()->create([
                'judul' => sprintf('Judul Artikel %02d', $i),
                'tanggal_publikasi' => Carbon::create(2026, 11, 30, 8)->subDays($i),
            ]);
        }

        $this->actingAs($this->akun('admin'))->get(route('artikel-edukasi.index'))
            ->assertSee('Judul Artikel 10')->assertDontSee('Judul Artikel 11');

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.index'))
            ->assertSee('Judul Artikel 09')->assertDontSee('Judul Artikel 10');
        $this->get(route('artikel-edukasi.index', ['page' => 2]))
            ->assertSee('Judul Artikel 10')->assertSee('Judul Artikel 12')->assertDontSee('Judul Artikel 09');
    }

    public function test_kartu_ringkasan_pengelola_menghitung_total_terbit_dan_draft(): void
    {
        ArtikelEdukasi::factory()->count(3)->create();
        ArtikelEdukasi::factory()->count(2)->draft()->create();

        $admin = $this->actingAs($this->akun('admin'))->get(route('artikel-edukasi.index'));
        $this->assertSame(['total' => 5, 'terbit' => 3, 'draft' => 2], $admin->viewData('ringkasan'));

        $ortu = $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.index'));
        $this->assertNull($ortu->viewData('ringkasan'));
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
        $this->assertSame(1, (new ArtikelEdukasi(['isi' => 'cuma sedikit kata']))->isiArtikel()->waktuBaca());
        $this->assertSame(1, (new ArtikelEdukasi(['isi' => str_repeat('kata ', 200)]))->isiArtikel()->waktuBaca());
        $this->assertSame(2, (new ArtikelEdukasi(['isi' => str_repeat('kata ', 201)]))->isiArtikel()->waktuBaca());
        $this->assertSame(3, (new ArtikelEdukasi(['isi' => str_repeat('kata ', 450)]))->isiArtikel()->waktuBaca());
    }

    public function test_ringkasan_tampil_memakai_ringkasan_atau_awal_isi(): void
    {
        $ada = new ArtikelEdukasi(['ringkasan' => 'Ringkasan buatan pengelola', 'isi' => 'Isi lain yang tidak dipakai']);
        $kosong = new ArtikelEdukasi(['ringkasan' => null, 'isi' => "## Subjudul\n- butir pertama\nIsi artikel yang pendek"]);
        $panjang = new ArtikelEdukasi(['ringkasan' => null, 'isi' => str_repeat('panjang ', 60)]);

        $this->assertSame('Ringkasan buatan pengelola', $ada->isiArtikel()->ringkasanTampil());
        $this->assertSame('Subjudul butir pertama Isi artikel yang pendek', $kosong->isiArtikel()->ringkasanTampil());
        // Batas 140 karakter teks ditambah tanda elipsis "...".
        $this->assertLessThanOrEqual(143, mb_strlen($panjang->isiArtikel()->ringkasanTampil()));
        $this->assertStringEndsWith('...', $panjang->isiArtikel()->ringkasanTampil());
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
        ], $a->isiArtikel()->bagian());
    }

    public function test_bagian_menangani_isi_windows_dan_tanda_strip_biasa(): void
    {
        $a = new ArtikelEdukasi(['isi' => "Suhu -5 derajat\r\n\r\n- Butir\r\n\r\nSelesai"]);

        $this->assertSame([
            ['tipe' => 'paragraf', 'teks' => 'Suhu -5 derajat'],
            ['tipe' => 'daftar', 'butir' => ['Butir']],
            ['tipe' => 'paragraf', 'teks' => 'Selesai'],
        ], $a->isiArtikel()->bagian());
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

    public function test_artikel_terkait_hanya_kategori_sama_dan_sudah_terbit(): void
    {
        $utama = ArtikelEdukasi::factory()->kategori('gizi')->create(['judul' => 'Artikel Utama']);
        ArtikelEdukasi::factory()->kategori('gizi')->create(['judul' => 'Gizi Terkait']);
        ArtikelEdukasi::factory()->kategori('gizi')->draft()->create(['judul' => 'Gizi Draft']);
        ArtikelEdukasi::factory()->kategori('mpasi')->create(['judul' => 'Beda Kategori']);

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.show', $utama))
            ->assertSee('Artikel Terkait')->assertSee('Gizi Terkait')
            ->assertDontSee('Gizi Draft')->assertDontSee('Beda Kategori');
    }

    public function test_tanpa_artikel_terkait_bagian_terkait_tidak_tampil(): void
    {
        $sendiri = ArtikelEdukasi::factory()->create();

        $this->actingAs($this->akun('orang_tua'))->get(route('artikel-edukasi.show', $sendiri))
            ->assertOk()->assertDontSee('Artikel Terkait');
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

    public function test_dashboard_semua_peran_menampilkan_artikel_terbit_terbaru_dan_pengumuman(): void
    {
        ArtikelEdukasi::factory()->create(['judul' => 'Artikel Terbit']);
        ArtikelEdukasi::factory()->draft()->create(['judul' => 'Artikel Draft']);
        Pengumuman::factory()->create(['judul' => 'Info Terbit']);

        foreach (['admin' => 'dashboard.admin', 'kader' => 'dashboard.kader', 'orang_tua' => 'dashboard.orang-tua'] as $role => $route) {
            $this->actingAs($this->akun($role))->get(route($route))
                ->assertOk()->assertSee('Artikel Edukasi')->assertSee('Artikel Terbit')->assertDontSee('Artikel Draft')
                ->assertSee('Pengumuman Terbaru')->assertSee('Info Terbit');
        }
    }

    public function test_dashboard_menampilkan_maksimal_tiga_artikel_terbaru(): void
    {
        foreach (range(1, 4) as $i) {
            ArtikelEdukasi::factory()->create(['judul' => "Berita ke-{$i}", 'tanggal_publikasi' => "2026-11-0{$i} 08:00:00"]);
        }

        $this->actingAs($this->akun('orang_tua'))->get(route('dashboard.orang-tua'))
            ->assertSee('Berita ke-4')->assertSee('Berita ke-2')->assertDontSee('Berita ke-1');
    }

    public function test_dashboard_tanpa_artikel_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs($this->akun('orang_tua'))->get(route('dashboard.orang-tua'))
            ->assertOk()->assertSee('Belum ada artikel edukasi.');
    }

    public function test_seeder_membuat_artikel_contoh_milik_admin_dan_aman_dijalankan_ulang(): void
    {
        $admin = $this->akun('admin');

        $this->seed(ArtikelEdukasiSeeder::class);

        $this->assertDatabaseCount('artikel_edukasi', 8);
        $this->assertSame(7, ArtikelEdukasi::dipublikasikan()->count());
        $this->assertSame(1, ArtikelEdukasi::where('status', 'draft')->count());
        $this->assertSame($admin->id, ArtikelEdukasi::first()->id_user);
        $this->assertSame([], array_diff(ArtikelEdukasi::pluck('kategori')->unique()->all(), array_keys(ArtikelEdukasi::KATEGORI)));

        $this->seed(ArtikelEdukasiSeeder::class);

        $this->assertDatabaseCount('artikel_edukasi', 8);
    }

    public function test_seeder_tanpa_admin_tetap_berjalan_dengan_penulis_kosong(): void
    {
        $this->seed(ArtikelEdukasiSeeder::class);

        $this->assertDatabaseCount('artikel_edukasi', 8);
        $this->assertNull(ArtikelEdukasi::first()->id_user);
    }
}
