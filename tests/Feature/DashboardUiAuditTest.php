<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuHamil;
use App\Models\Kader;
use App\Models\OrangTua;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardUiAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_semua_aktor_aman_saat_tabel_opsional_sprint2_belum_ada(): void
    {
        Schema::dropIfExists('artikel_edukasi');
        Schema::dropIfExists('kipi');
        Schema::dropIfExists('laporan_bulanan');
        Schema::dropIfExists('pemantauan_perkembangan');

        $admin = User::factory()->admin()->create();
        $kader = User::factory()->kader()->create();
        $ortu = User::factory()->role('orang_tua')->create();

        $this->actingAs($admin)->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('dusk="stat-total-balita"', false)
            ->assertSee('dusk="stat-total-bumil"', false)
            ->assertSee('dusk="stat-pemeriksaan-bulan-ini"', false)
            ->assertSee('dusk="stat-perlu-perhatian"', false)
            ->assertSee('dusk="table-recent-activities"', false);

        $this->actingAs($kader)->get(route('dashboard.kader'))
            ->assertOk()
            ->assertSee('dusk="btn-tambah-balita"', false)
            ->assertSee('dusk="btn-tambah-bumil"', false)
            ->assertSee('dusk="stat-total-balita"', false)
            ->assertSee('dusk="stat-total-bumil"', false)
            ->assertSee('dusk="stat-pemeriksaan-bulan-ini"', false)
            ->assertSee('dusk="stat-perlu-perhatian"', false)
            ->assertSee('dusk="table-recent-activities"', false);

        $this->actingAs($ortu)->get(route('dashboard.orang-tua'))
            ->assertOk()
            ->assertSee('Belum ada artikel edukasi.');
    }

    public function test_smoke_check_rute_utama_admin_kader_dan_orang_tua(): void
    {
        $unit = UnitPosyandu::create([
            'nama_pos' => 'Posyandu Melati',
            'rw_dusun' => 'RW 01',
            'alamat' => 'Jl. Melati No. 1',
        ]);

        $balita = Balita::create([
            'id_unit' => $unit->id,
            'nama' => 'Aisyah Putri',
            'nik' => '3273016001260001',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        $ortuModel = OrangTua::create([
            'nama' => 'Siti Aminah',
            'nik' => '3273014501900001',
            'hubungan' => 'ibu',
        ]);

        IbuHamil::factory()->create(['id_unit' => $unit->id]);

        $admin = User::factory()->admin()->create();
        $kaderUser = User::factory()->kader()->create();
        Kader::create([
            'id_user' => $kaderUser->id,
            'id_unit' => $unit->id,
            'nama' => 'Kader Uji',
            'nik' => '3273015501920099',
            'jenis_kelamin' => 'P',
            'no_hp' => '081234567890',
            'status' => 'aktif',
        ]);
        $ortuUser = User::factory()->role('orang_tua')->create();

        // Admin routes
        $this->actingAs($admin);
        foreach ([
            route('dashboard.admin'),
            route('balita.index'),
            route('orang-tua.index'),
            route('orang-tua.show', $ortuModel),
            route('unit-posyandu.index'),
            route('unit-posyandu.show', $unit),
            route('pengumuman.index'),
            route('stok-vitamin-obat.index'),
            route('artikel-edukasi.index'),
            route('kader.index'),
            route('jadwal.index'),
            route('absensi.rekap'),
            route('pengukuran.index', ['balita_id' => $balita->id]),
            route('menu-mpasi.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Kader routes
        $this->actingAs($kaderUser);
        foreach ([
            route('dashboard.kader'),
            route('balita.index'),
            route('ibu-hamil.index'),
            route('orang-tua.index'),
            route('orang-tua.show', $ortuModel),
            route('unit-posyandu.index'),
            route('unit-posyandu.show', $unit),
            route('pengumuman.index'),
            route('artikel-edukasi.index'),
            route('jadwal.index'),
            route('absensi.index'),
            route('laporan-bulanan.index'),
            route('vaksin.index'),
            route('imunisasi.index'),
            route('pemberian-vitamin.index'),
            route('jadwal-imunisasi.index'),
            route('kipi.index'),
            route('kipi.rekap'),
            route('pengukuran.index', ['balita_id' => $balita->id]),
            route('perkembangan.index', ['balita_id' => $balita->id]),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Orang tua routes
        $this->actingAs($ortuUser);
        foreach ([
            route('dashboard.orang-tua'),
            route('pengumuman.index'),
            route('artikel-edukasi.index'),
            route('anak.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_database_seeder_idempoten_dijalankan_berulang(): void
    {
        $this->seed();

        $jumlahAwal = [
            'users' => \App\Models\User::count(),
            'unit_posyandu' => UnitPosyandu::count(),
            'orang_tua' => OrangTua::count(),
            'balita' => Balita::count(),
            'ibu_hamil' => IbuHamil::count(),
            'pemeriksaan_kehamilan' => \App\Models\PemeriksaanKehamilan::count(),
            'pengukuran' => \App\Models\Pengukuran::count(),
            'artikel_edukasi' => \App\Models\ArtikelEdukasi::count(),
            'kipi' => \App\Models\Kipi::count(),
            'pemantauan_perkembangan' => \App\Models\PemantauanPerkembangan::count(),
            'laporan_bulanan' => \App\Models\LaporanBulanan::count(),
        ];

        $this->assertGreaterThan(0, $jumlahAwal['ibu_hamil']);
        $this->assertGreaterThan(0, $jumlahAwal['pemantauan_perkembangan']);
        $this->assertGreaterThan(0, $jumlahAwal['laporan_bulanan']);

        // Jalankan ulang: jumlah seluruh tabel harus tetap sama persis
        $this->seed();

        foreach ($jumlahAwal as $tabel => $expected) {
            $this->assertDatabaseCount($tabel, $expected);
        }
    }
}
