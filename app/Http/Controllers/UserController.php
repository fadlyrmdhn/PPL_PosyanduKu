<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public const ROLES = ['admin', 'kader', 'orang_tua'];

    public function index(Request $request): View
    {
        $q = is_string($request->q) ? trim($request->q) : '';
        $role = is_string($request->role) && in_array($request->role, self::ROLES, true)
            ? $request->role
            : null;

        $users = User::query()
            ->with(['kader', 'orangTua'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when($role !== null, fn ($query) => $query->where('role', $role))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'total' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'kader' => User::where('role', 'kader')->count(),
            'orang_tua' => User::where('role', 'orang_tua')->count(),
        ];

        return view('admin.users.index', compact('users', 'q', 'role', 'ringkasan'));
    }

    public function create(): View
    {
        return view('admin.users.create', $this->opsiProfil());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->pesan());

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'nama' => $validated['nama'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
            ]);

            $this->sinkronProfil($user, $validated);
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $user->load(['kader', 'orangTua']);

        return view('admin.users.edit', ['user' => $user] + $this->opsiProfil($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate($this->rules($user), $this->pesan());

        DB::transaction(function () use ($user, $validated) {
            $payload = [
                'nama' => $validated['nama'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ];

            if (filled($validated['password'] ?? null)) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);
            $this->sinkronProfil($user, $validated);
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif login.');
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun tidak dapat dihapus karena masih memiliki riwayat pencatatan layanan.');
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    private function opsiProfil(?User $user = null): array
    {
        $kaderList = Schema::hasTable('kader')
            ? Kader::where(function ($q) use ($user) {
                $q->whereNull('id_user');
                if ($user) {
                    $q->orWhere('id_user', $user->id);
                }
            })->orderBy('nama')->get()
            : collect();

        $orangTuaList = Schema::hasTable('orang_tua')
            ? OrangTua::where(function ($q) use ($user) {
                $q->whereNull('id_user');
                if ($user) {
                    $q->orWhere('id_user', $user->id);
                }
            })->orderBy('nama')->get()
            : collect();

        return compact('kaderList', 'orangTuaList');
    }

    private function sinkronProfil(User $user, array $validated): void
    {
        if ($user->role === 'kader' && Schema::hasTable('kader') && ! empty($validated['kader_id'])) {
            Kader::where('id_user', $user->id)->where('id', '!=', $validated['kader_id'])->update(['id_user' => null]);
            Kader::where('id', $validated['kader_id'])->update(['id_user' => $user->id]);
        }

        if ($user->role === 'orang_tua' && Schema::hasTable('orang_tua') && ! empty($validated['orang_tua_id'])) {
            OrangTua::where('id_user', $user->id)->where('id', '!=', $validated['orang_tua_id'])->update(['id_user' => null]);
            OrangTua::where('id', $validated['orang_tua_id'])->update(['id_user' => $user->id]);
        }
    }

    private function rules(?User $user = null): array
    {
        $passwordRules = $user
            ? ['nullable', 'string', 'min:8', 'confirmed']
            : ['required', 'string', 'min:8', 'confirmed'];

        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => $passwordRules,
            'kader_id' => ['nullable', 'integer', 'exists:kader,id'],
            'orang_tua_id' => ['nullable', 'integer', 'exists:orang_tua,id'],
        ];
    }

    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama maksimal 255 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran pengguna tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
