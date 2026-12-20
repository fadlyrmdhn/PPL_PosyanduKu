<?php

namespace Tests\Browser\Concerns;

use App\Models\User;
use Laravel\Dusk\Browser;

/**
 * Alat bantu bersama untuk skenario UAT: membuat akun, login lewat form (seperti pengguna sungguhan),
 * logout, memeriksa akses ditolak, dan mengisi input tanggal.
 */
trait SkenarioUat
{
    /** Membuat akun uji dengan username tetap. Kata sandi akun dari factory adalah "password". */
    protected function akun(string $role, array $ubah = []): User
    {
        return User::factory()->role($role)->create($ubah + [
            'nama' => 'UAT '.ucfirst(str_replace('_', ' ', $role)),
            'username' => 'uat_'.$role,
        ]);
    }

    /** Login lewat halaman /login (bukan loginAs) lalu menunggu dashboard sesuai peran tampil. */
    protected function masuk(Browser $browser, User $user): Browser
    {
        return $browser->visit('/login')
            ->type('login', $user->username)
            ->type('password', 'password')
            ->press('Masuk')
            ->waitForLocation(route($user->homeRoute(), [], false))
            ->assertSee('Halo, '.$user->nama);
    }

    /** Logout lewat tombol "Keluar" di header dan menunggu halaman login. */
    protected function keluar(Browser $browser): Browser
    {
        return $browser->press('Keluar')->waitForLocation('/login');
    }

    /** Halaman yang ditolak karena peran tidak sesuai menampilkan kode 403. */
    protected function assertDitolak(Browser $browser, string $path): Browser
    {
        return $browser->visit($path)->assertSee('403');
    }

    /** Mengisi input date atau datetime-local lewat JavaScript karena pengetikan manual bergantung pada locale browser. */
    protected function isiTanggal(Browser $browser, string $name, string $nilai): Browser
    {
        $browser->script("document.querySelector('[name=\"{$name}\"]').value = '{$nilai}';");

        return $browser;
    }

    /** Menunggu hasil filter (form GET) terpasang di URL sebelum memeriksa isi halaman. */
    protected function tungguQuery(Browser $browser, string $potongan): Browser
    {
        return $browser->waitUntil("window.location.search.indexOf('{$potongan}') !== -1");
    }
}
