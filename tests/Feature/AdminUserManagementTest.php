<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\Kader;
use App\Models\OrangTua;
use App\Models\Pengukuran;
use App\Models\UnitPosyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tidak_ada_fitur_register_publik_di_login(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('/register');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->post(route('admin.users.store'), [])->assertRedirect(route('login'));
    }

    public function test_kader_dan_orang_tua_mendapat_403_untuk_semua_rute_kelola_pengguna(): void
    {
        $target = User::factory()->kader()->create();

        foreach (['kader', 'orang_tua'] as $role) {
            $aktor = User::factory()->role($role)->create();

            $this->actingAs($aktor)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($aktor)->get(route('admin.users.create'))->assertForbidden();
            $this->actingAs($aktor)->post(route('admin.users.store'), [
                'nama' => 'Akun Uji',
                'username' => 'akun_uji_'.$role,
                'email' => "uji_{$role}@posyanduku.test",
                'role' => 'kader',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertForbidden();
            $this->actingAs($aktor)->get(route('admin.users.edit', $target))->assertForbidden();
            $this->actingAs($aktor)->put(route('admin.users.update', $target), [
                'nama' => 'Ubah',
                'username' => $target->username,
                'email' => $target->email,
                'role' => 'kader',
            ])->assertForbidden();
            $this->actingAs($aktor)->delete(route('admin.users.destroy', $target))->assertForbidden();
        }
    }

    public function test_menu_kelola_pengguna_hanya_tampil_untuk_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $kader = User::factory()->kader()->create();
        $ortu = User::factory()->role('orang_tua')->create();

        $this->actingAs($admin)->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('Kelola Pengguna');

        $this->actingAs($kader)->get(route('dashboard.kader'))
            ->assertOk()
            ->assertDontSee('Kelola Pengguna');

        $this->actingAs($ortu)->get(route('dashboard.orang-tua'))
            ->assertOk()
            ->assertDontSee('Kelola Pengguna');
    }

    public function test_admin_dapat_membuat_akun_semua_peran_dan_akun_bisa_login(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            ['admin', 'Admin Baru', 'admin_baru', 'admin.baru@posyanduku.test', 'dashboard.admin'],
            ['kader', 'Kader Baru', 'kader_baru', 'kader.baru@posyanduku.test', 'dashboard.kader'],
            ['orang_tua', 'Ortu Baru', 'ortu_baru', 'ortu.baru@posyanduku.test', 'dashboard.orang-tua'],
        ] as [$role, $nama, $username, $email, $homeRoute]) {
            $this->actingAs($admin)
                ->post(route('admin.users.store'), [
                    'nama' => $nama,
                    'username' => $username,
                    'email' => $email,
                    'role' => $role,
                    'password' => 'rahasia123',
                    'password_confirmation' => 'rahasia123',
                ])
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHas('success');

            $created = User::where('email', $email)->first();
            $this->assertNotNull($created);
            $this->assertSame($role, $created->role);
            $this->assertTrue(Hash::check('rahasia123', $created->password));

            // Verifikasi akun baru bisa login via /login
            $this->post(route('logout'));
            $this->post(route('login'), [
                'login' => $username,
                'password' => 'rahasia123',
            ])->assertRedirect(route($homeRoute));
            $this->assertAuthenticatedAs($created);
            $this->post(route('logout'));
        }
    }

    public function test_admin_dapat_menautkan_profil_kader_dan_orang_tua_saat_buat_akun(): void
    {
        $admin = User::factory()->admin()->create();
        $unit = UnitPosyandu::create(['nama_pos' => 'Posyandu Melati', 'rw_dusun' => 'RW 01', 'alamat' => 'Jl. Melati']);
        $kaderProfil = Kader::create([
            'id_unit' => $unit->id,
            'nama' => 'Kader Belum Punya Akun',
            'nik' => '3273011111110099',
            'jenis_kelamin' => 'P',
            'no_hp' => '081200000001',
            'status' => 'aktif',
        ]);
        $ortuProfil = OrangTua::create([
            'nama' => 'Ortu Belum Punya Akun',
            'nik' => '3273012222220099',
            'hubungan' => 'ibu',
        ]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'nama' => 'Akun Kader Profil',
            'username' => 'kader_profil',
            'email' => 'kader.profil@posyanduku.test',
            'role' => 'kader',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'kader_id' => $kaderProfil->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'nama' => 'Akun Ortu Profil',
            'username' => 'ortu_profil',
            'email' => 'ortu.profil@posyanduku.test',
            'role' => 'orang_tua',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'orang_tua_id' => $ortuProfil->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame(User::where('username', 'kader_profil')->value('id'), $kaderProfil->fresh()->id_user);
        $this->assertSame(User::where('username', 'ortu_profil')->value('id'), $ortuProfil->fresh()->id_user);
    }

    public function test_validasi_menolak_duplikat_dan_password_kurang_dari_8_karakter(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = User::factory()->kader()->create([
            'username' => 'kader_ada',
            'email' => 'ada@posyanduku.test',
        ]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'nama' => 'Duplikat',
            'username' => $existing->username,
            'email' => $existing->email,
            'role' => 'kader',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertSessionHasErrors(['username', 'email', 'password']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'nama' => 'Konfirmasi Beda',
            'username' => 'unik_user',
            'email' => 'unik@posyanduku.test',
            'role' => 'bukan_role',
            'password' => 'password123',
            'password_confirmation' => 'berbeda123',
        ])->assertSessionHasErrors(['role', 'password']);
    }

    public function test_admin_dapat_cari_filter_dan_ubah_akun_pengguna(): void
    {
        $admin = User::factory()->admin()->create(['nama' => 'Admin Utama']);
        $kader = User::factory()->kader()->create(['nama' => 'Siti Kader', 'username' => 'siti_kader', 'email' => 'siti@posyanduku.test']);
        User::factory()->role('orang_tua')->create(['nama' => 'Budi Ortu', 'username' => 'budi_ortu']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'siti_kader', 'role' => 'kader']))
            ->assertOk()
            ->assertSee('Siti Kader')
            ->assertDontSee('Budi Ortu');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $kader), [
                'nama' => 'Siti Kader Diperbarui',
                'username' => 'siti_kader',
                'email' => 'siti@posyanduku.test',
                'role' => 'kader',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $kader->id,
            'nama' => 'Siti Kader Diperbarui',
        ]);
    }

    public function test_admin_tidak_bisa_menghapus_akun_sendiri_tetapi_bisa_hapus_akun_lain(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->role('orang_tua')->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_hapus_akun_yang_punya_riwayat_pencatatan_ditolak_dengan_aman(): void
    {
        $admin = User::factory()->admin()->create();
        $kader = User::factory()->kader()->create();
        $unit = UnitPosyandu::create(['nama_pos' => 'Posyandu Mawar', 'rw_dusun' => 'RW 02', 'alamat' => 'Jl. Mawar']);
        $balita = Balita::create([
            'id_unit' => $unit->id,
            'nama' => 'Balita Uji',
            'nik' => '3273010101250088',
            'tanggal_lahir' => now()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        Pengukuran::create([
            'id_balita' => $balita->id,
            'tanggal_ukur' => now()->toDateString(),
            'usia_bulan' => 10,
            'berat_badan' => 9.0,
            'tinggi_badan' => 72.0,
            'cara_ukur' => 'terlentang',
            'id_user' => $kader->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $kader))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $kader->id]);
    }
}
