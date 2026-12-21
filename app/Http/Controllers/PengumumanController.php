<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengumumanRequest;
use App\Models\Pengumuman;
use Illuminate\Http\Request;

class PengumumanController extends Controller
{
    public function index(Request $request)
    {
        $isAdmin = $this->adalahAdmin($request);

        $pengumuman = Pengumuman::daftar($isAdmin, $request->status, $request->q)->withQueryString();

        return view('pengumuman.index', compact('pengumuman', 'isAdmin'));
    }

    public function show(Request $request, Pengumuman $pengumuman)
    {
        $isAdmin = $this->adalahAdmin($request);

        abort_unless($isAdmin || $pengumuman->isDipublikasikan(), 403, 'Pengumuman ini belum dipublikasikan.');

        $pengumuman->load('pembuat');

        return view('pengumuman.show', compact('pengumuman', 'isAdmin'));
    }

    public function create()
    {
        return view('pengumuman.create', ['pengumuman' => new Pengumuman(['status' => Pengumuman::STATUS_DRAFT])]);
    }

    public function store(PengumumanRequest $request)
    {
        $data = $this->siapkan($request->validated());
        $data['id_user'] = $request->user()->id;

        Pengumuman::create($data);

        return redirect()->route('pengumuman.index')->with('success', 'Data pengumuman berhasil ditambahkan.');
    }

    public function edit(Pengumuman $pengumuman)
    {
        return view('pengumuman.edit', compact('pengumuman'));
    }

    public function update(PengumumanRequest $request, Pengumuman $pengumuman)
    {
        $pengumuman->update($this->siapkan($request->validated()));

        return redirect()->route('pengumuman.index')->with('success', 'Data pengumuman berhasil diperbarui.');
    }

    /** Tombol cepat untuk menerbitkan draft. */
    public function publikasikan(Pengumuman $pengumuman)
    {
        if ($pengumuman->isDipublikasikan()) {
            return back()->with('success', 'Pengumuman sudah dipublikasikan.');
        }

        $pengumuman->publikasikan();

        return back()->with('success', 'Data pengumuman berhasil dipublikasikan.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $pengumuman->delete();

        return redirect()->route('pengumuman.index')->with('success', 'Data pengumuman berhasil dihapus.');
    }

    private function adalahAdmin(Request $request): bool
    {
        return $request->user()->role === 'admin';
    }

    /** Dipublikasikan tanpa tanggal terbit: isi otomatis dengan waktu sekarang (WIB). */
    private function siapkan(array $data): array
    {
        if ($data['status'] === Pengumuman::STATUS_DIPUBLIKASIKAN && empty($data['tanggal_terbit'])) {
            $data['tanggal_terbit'] = Pengumuman::sekarang();
        }

        return $data;
    }
}
