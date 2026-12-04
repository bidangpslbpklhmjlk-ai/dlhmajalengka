<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KelolaAkunController extends Controller
{
    /** @return array<string, array{label: string, bidang: string|null}> */
    private function roles(): array
    {
        return config('bidang.roles', []);
    }

    public function index(): View
    {
        $admins = Admin::query()->latest()->get();

        return view('Admin.akun-admin', ['admins' => $admins]);
    }

    public function create(): View
    {
        return view('Admin.akun-admin-form', [
            'admin' => new Admin(),
            'roles' => $this->roles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAccount($request);

        // Password otomatis di-hash oleh cast pada model Admin.
        Admin::create($validated);

        return redirect()->route('admin.kelola-akun.index')
            ->with('success', 'Admin baru berhasil ditambahkan.');
    }

    public function edit(Admin $admin): View
    {
        return view('Admin.akun-admin-form', [
            'admin' => $admin,
            'roles' => $this->roles(),
        ]);
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $validated = $this->validateAccount($request, $admin);

        $current = Auth::guard('admin')->user();

        if (
            $current
            && (string) $current->getKey() === (string) $admin->getKey()
            && $validated['role'] !== Admin::ROLE_SUPER_ADMIN
        ) {
            return redirect()->back()->withErrors([
                'role' => 'Role akun sendiri tidak boleh diturunkan.',
            ])->withInput();
        }

        if ($this->isLastSuperAdmin($admin, $validated['role'])) {
            return redirect()->back()->withErrors([
                'role' => 'Minimal harus ada satu akun super admin.',
            ])->withInput();
        }

        $admin->fill($validated)->save();

        return redirect()->route('admin.kelola-akun.index')
            ->with('success', 'Data akun ' . $admin->username . ' berhasil diperbarui.');
    }

    public function resetPassword(Request $request, Admin $admin): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Password otomatis di-hash oleh cast pada model Admin.
        $admin->password = $request->password;
        $admin->save();

        return redirect()->route('admin.kelola-akun.edit', $admin)
            ->with('success', 'Password akun ' . $admin->username . ' berhasil direset.');
    }

    public function destroy(Admin $admin): RedirectResponse
    {
        $current = Auth::guard('admin')->user();

        if ($current && (string) $current->getKey() === (string) $admin->getKey()) {
            return redirect()->back()->with('error', 'Akun sendiri tidak bisa dihapus. Gunakan menu Akun Saya.');
        }

        if ($this->isLastSuperAdmin($admin, null)) {
            return redirect()->back()->with('error', 'Minimal harus ada satu akun super admin.');
        }

        $username = $admin->username;
        $admin->delete();

        return redirect()->route('admin.kelola-akun.index')
            ->with('success', 'Akun ' . $username . ' berhasil dihapus.');
    }

    /** Validasi data akun. Saat membuat akun baru, password ikut divalidasi. */
    private function validateAccount(Request $request, ?Admin $admin = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                'regex:/^[a-zA-Z0-9._-]+$/',
                function ($attribute, $value, $fail) use ($admin): void {
                    $found = Admin::where('username', $value)->first();

                    if ($found && (! $admin || (string) $found->getKey() !== (string) $admin->getKey())) {
                        $fail('Username sudah digunakan admin lain.');
                    }
                },
            ],
            'email' => [
                'required', 'email', 'max:255',
                function ($attribute, $value, $fail) use ($admin): void {
                    $found = Admin::where('email', $value)->first();

                    if ($found && (! $admin || (string) $found->getKey() !== (string) $admin->getKey())) {
                        $fail('Email sudah digunakan admin lain.');
                    }
                },
            ],
            'role' => ['required', Rule::in(array_keys($this->roles()))],
        ];

        if (! $admin) {
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        return $request->validate($rules, [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, underscore, dan tanda hubung.',
        ]);
    }

    /** Cegah super admin terakhir diturunkan role-nya atau dihapus. */
    private function isLastSuperAdmin(Admin $admin, ?string $newRole): bool
    {
        if (! $admin->isSuperAdmin() || $newRole === Admin::ROLE_SUPER_ADMIN) {
            return false;
        }

        return Admin::where('role', Admin::ROLE_SUPER_ADMIN)->count() <= 1;
    }
}
