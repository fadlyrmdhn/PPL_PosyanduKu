<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\JadwalImunisasi;
use App\Models\OrangTua;
use App\Models\Pengumuman;
use App\Models\UnitPosyandu;
use App\Models\User;
use App\Models\Vaksin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardOrangTuaTest extends TestCase
{
    use RefreshDatabase;

    private UnitPosyandu $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);
    }

    public function test_orang_tua_hanya_melihat_anak_miliknya_di_widget_dashboard(): void
    {
        $userOrtu = User::factory()->role('orang_tua')->create(['email' => 'ortu@posyanduku.test']);
        $userLain = User::factory()->role('orang_tua')->create();

        $ortu = OrangTua::create([
            'id_user' => $userOrtu->id,
            'nama' => 'Siti Aminah',
            'nik' => '3273011111110001',
            'hubungan' => 'ibu',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 2',
        ]);

        $ortuLain = OrangTua::create([
            'id_user' => $userLain->id,
            'nama' => 'Budi Ibu',
            'nik' => '3273011111110002',
            'hubungan' => 'ibu',
            'no_hp' => '081234567891',
            'alamat' => 'Jl. Mawar No. 3',
        ]);

        $anakSendiri = Balita::create([
            'id_unit' => $this->unit->id,
            'nama' => 'Nadia Putri',
            'nik' => '3273010101250001',
            'tanggal_lahir' => now()->subMonths(5)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        $anakOrangLain = Balita::create([
            'id_unit' => $this->unit->id,
            'nama' => 'Raka Pratama',
            'nik' => '3273010101250002',
            'tanggal_lahir' => now()->subMonths(7)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        $ortu->balita()->attach($anakSendiri->id);
        $ortuLain->balita()->attach($anakOrangLain->id);

        $this->actingAs($userOrtu)
            ->get(route('dashboard.orang-tua'))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('5 bulan')
            ->assertDontSee('Raka Pratama');
    }

    public function test_widget_ortu_anak_menampilkan_jadwal_terjadwal_terdekat_dan_usia_singkat(): void
    {
        $userOrtu = User::factory()->role('orang_tua')->create();
        $ortu = OrangTua::create([
            'id_user' => $userOrtu->id,
            'nama' => 'Ibu Nadia',
            'nik' => '3273011111110003',
            'hubungan' => 'ibu',
            'no_hp' => '081234567892',
            'alamat' => 'Jl. Melati No. 4',
        ]);

        $balita = Balita::create([
            'id_unit' => $this->unit->id,
            'nama' => 'Zaki Ramadhan',
            'nik' => '3273010101240003',
            'tanggal_lahir' => now()->subMonths(14)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        $ortu->balita()->attach($balita->id);

        $vaksinSelesai = Vaksin::create(['nama_vaksin' => 'BCG', 'usia_pemberian_bulan' => 1, 'dosis_ke' => 1]);
        $vaksinTerlewat = Vaksin::create(['nama_vaksin' => 'Polio 1', 'usia_pemberian_bulan' => 2, 'dosis_ke' => 1]);
        $vaksinTerdekat = Vaksin::create(['nama_vaksin' => 'DPT-HB-Hib 3', 'usia_pemberian_bulan' => 4, 'dosis_ke' => 3]);
        $vaksinLebihJauh = Vaksin::create(['nama_vaksin' => 'Campak', 'usia_pemberian_bulan' => 9, 'dosis_ke' => 1]);

        JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksinSelesai->id,
            'tanggal_jadwal' => now()->addDays(2)->toDateString(),
            'status' => 'selesai',
        ]);

        JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksinTerlewat->id,
            'tanggal_jadwal' => now()->subDays(3)->toDateString(),
            'status' => 'terjadwal',
        ]);

        JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksinLebihJauh->id,
            'tanggal_jadwal' => now()->addDays(20)->toDateString(),
            'status' => 'terjadwal',
        ]);

        JadwalImunisasi::create([
            'id_balita' => $balita->id,
            'id_vaksin' => $vaksinTerdekat->id,
            'tanggal_jadwal' => now()->addDays(5)->toDateString(),
            'status' => 'terjadwal',
        ]);

        $this->actingAs($userOrtu)
            ->get(route('dashboard.orang-tua'))
            ->assertOk()
            ->assertSee('Zaki Ramadhan')
            ->assertSee('1 thn 2 bln')
            ->assertSee('DPT-HB-Hib 3')
            ->assertSee(now()->addDays(5)->format('d-m-Y'))
            ->assertDontSee('Campak')
            ->assertDontSee('Polio 1');
    }

    public function test_akun_orang_tua_tanpa_anak_tidak_error_dan_menampilkan_pesan_kosong(): void
    {
        $userTanpaAnak = User::factory()->role('orang_tua')->create();

        $this->actingAs($userTanpaAnak)
            ->get(route('dashboard.orang-tua'))
            ->assertOk()
            ->assertSee('Belum ada data anak yang terhubung ke akun Anda.');
    }

    public function test_widget_ortu_info_menampilkan_pengumuman_dan_maksimal_tiga_artikel_terbit(): void
    {
        $userOrtu = User::factory()->role('orang_tua')->create();

        Pengumuman::factory()->create(['judul' => 'Jadwal Posyandu Minggu Ini']);
        Pengumuman::factory()->draft()->create(['judul' => 'Pengumuman Rahasia Draft']);

        // Jika PBI-6 belum ter-merge, buat tabel & model sementara di test untuk verifikasi query widget
        if (! Schema::hasTable('artikel_edukasi')) {
            Schema::create('artikel_edukasi', function (Blueprint $table) {
                $table->id();
                $table->string('judul');
                $table->string('kategori')->default('imunisasi');
                $table->string('status')->default('draft');
                $table->timestamp('tanggal_publikasi')->nullable();
                $table->timestamps();
            });
        }

        if (! class_exists(\App\Models\ArtikelEdukasi::class)) {
            eval('namespace App\\Models; class ArtikelEdukasi extends \\Illuminate\\Database\\Eloquent\\Model { protected $table = "artikel_edukasi"; protected $guarded = []; }');
        }

        DB::table('artikel_edukasi')->insert([
            [
                'judul' => 'Artikel Draft Rahasia',
                'kategori' => 'imunisasi',
                'isi' => 'Konten artikel edukasi.',
                'status' => 'draft',
                'tanggal_publikasi' => null,
            ],
            [
                'judul' => 'Artikel Terlama',
                'kategori' => 'gizi',
                'isi' => 'Konten artikel edukasi.',
                'status' => 'dipublikasikan',
                'tanggal_publikasi' => now()->subDays(10),
            ],
            [
                'judul' => 'Artikel Terbit 1',
                'kategori' => 'mpasi',
                'isi' => 'Konten artikel edukasi.',
                'status' => 'dipublikasikan',
                'tanggal_publikasi' => now()->subDays(3),
            ],
            [
                'judul' => 'Artikel Terbit 2',
                'kategori' => 'imunisasi',
                'isi' => 'Konten artikel edukasi.',
                'status' => 'dipublikasikan',
                'tanggal_publikasi' => now()->subDays(2),
            ],
            [
                'judul' => 'Artikel Terbit 3',
                'kategori' => 'tumbuh_kembang',
                'isi' => 'Konten artikel edukasi.',
                'status' => 'dipublikasikan',
                'tanggal_publikasi' => now()->subDay(),
            ],
        ]);

        $this->actingAs($userOrtu)
            ->get(route('dashboard.orang-tua'))
            ->assertOk()
            ->assertSee('Jadwal Posyandu Minggu Ini')
            ->assertDontSee('Pengumuman Rahasia Draft')
            ->assertSee('Artikel Terbit 3')
            ->assertSee('Artikel Terbit 2')
            ->assertSee('Artikel Terbit 1')
            ->assertDontSee('Artikel Terlama')
            ->assertDontSee('Artikel Draft Rahasia');
    }

    public function test_widget_orang_tua_tidak_tampil_untuk_kader_dan_admin(): void
    {
        $kader = User::factory()->role('kader')->create();
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($kader)
            ->get(route('dashboard.kader'))
            ->assertOk()
            ->assertDontSee('Ringkasan Anak &amp; Jadwal Imunisasi', false);

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertDontSee('Ringkasan Anak &amp; Jadwal Imunisasi', false);
    }
}
