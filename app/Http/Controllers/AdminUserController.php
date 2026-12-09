<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Daftar seluruh peran resmi yang tersedia di sistem CarCheck.
     *
     * @var list<string>
     */
    private const ROLES = [
        'Inspektur Independen',
        'Showroom / Dealer',
        'Calon Pembeli',
        'Admin',
    ];

    /**
     * Tampilkan halaman manajemen pengguna dan pendaftaran akun Inspektur Independen.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $hasCityColumn = Schema::hasColumn('users', 'city');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search, $hasCityColumn): void {
                $query->where(function ($subQuery) use ($search, $hasCityColumn): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                    if ($hasCityColumn) {
                        $subQuery->orWhere('city', 'like', "%{$search}%");
                    }
                });
            })
            ->when(in_array($roleFilter, self::ROLES, true), function ($query) use ($roleFilter): void {
                $query->where('role', $roleFilter);
            })
            ->orderByRaw("CASE role WHEN 'Admin' THEN 1 WHEN 'Inspektur Independen' THEN 2 WHEN 'Showroom / Dealer' THEN 3 ELSE 4 END")
            ->latest('id')
            ->get();

        $stats = [
            'total' => User::count(),
            'inspectors' => User::where('role', 'Inspektur Independen')->count(),
            'dealers' => User::where('role', 'Showroom / Dealer')->count(),
            'buyers' => User::where('role', 'Calon Pembeli')->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'stats' => $stats,
            'roles' => self::ROLES,
            'search' => $search,
            'roleFilter' => $roleFilter,
        ]);
    }

    /**
     * Daftarkan akun baru oleh Admin (termasuk akun Inspektur Independen).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => [
                Rule::requiredIf(fn () => $request->input('role') === 'Inspektur Independen'),
                'nullable',
                'string',
                'max:80',
            ],
            'role' => ['required', 'string', Rule::in(self::ROLES)],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'city.required' => 'Kota wilayah kerja wajib diisi untuk akun Inspektur Independen.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ];

        if (Schema::hasColumn('users', 'city')) {
            $userData['city'] = filled($validated['city'] ?? null) ? trim($validated['city']) : null;
        }

        $user = User::create($userData);

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$user->name} ({$user->role}) berhasil didaftarkan.");
    }

    /**
     * Perbarui peran atau kota wilayah kerja pengguna yang sudah ada.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(self::ROLES)],
            'city' => [
                Rule::requiredIf(fn () => $request->input('role') === 'Inspektur Independen'),
                'nullable',
                'string',
                'max:80',
            ],
        ], [
            'city.required' => 'Kota wilayah kerja wajib diisi saat menetapkan peran Inspektur Independen.',
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== 'Admin') {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menurunkan peran Admin pada akun yang sedang aktif digunakan.');
        }

        $updateData = ['role' => $validated['role']];
        if (Schema::hasColumn('users', 'city')) {
            $updateData['city'] = filled($validated['city'] ?? null) ? trim($validated['city']) : null;
        }

        $user->update($updateData);

        return redirect()->route('admin.users.index')
            ->with('success', "Peran {$user->name} berhasil diperbarui menjadi {$user->role}.");
    }

    /**
     * Hapus akun pengguna dari sistem (kecuali akun Admin yang sedang aktif).
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Admin yang sedang aktif digunakan.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$name} telah dihapus dari sistem.");
    }
}
