<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AkunSayaController extends Controller
{
    private function admin(): Admin
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        return $admin;
    }

    public function index(): View
    {
        return view('Admin.akun-saya', ['admin' => $this->admin()]);
    }

    public function updateUsername(Request $request): RedirectResponse
    {
        $admin = $this->admin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                'regex:/^[a-zA-Z0-9._-]+$/',
                function ($attribute, $value, $fail) use ($admin): void {
                    $found = Admin::where('username', $value)->first();

                    if ($found && (string) $found->getKey() !== (string) $admin->getKey()) {
                        $fail('Username sudah digunakan admin lain.');
                    }
                },
            ],
            'email' => [
                'required', 'email', 'max:255',
                function ($attribute, $value, $fail) use ($admin): void {
                    $found = Admin::where('email', $value)->first();

                    if ($found && (string) $found->getKey() !== (string) $admin->getKey()) {
                        $fail('Email sudah digunakan admin lain.');
                    }
                },
            ],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, underscore, dan tanda hubung.',
        ]);

        // Password tidak disentuh di sini, jadi session login tetap aman.
        $admin->fill($validated)->save();

        return redirect()->route('admin.akun-saya')
            ->with('success', 'Username dan data akun berhasil diperbarui.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $admin = $this->admin();

        $request->validate([
            'current_password' => [
                'required',
                function ($attribute, $value, $fail) use ($admin): void {
                    if (! Hash::check($value, $admin->password)) {
                        $fail('Password saat ini tidak benar.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Password otomatis di-hash oleh cast pada model Admin.
        $admin->password = $request->password;
        $admin->save();

        return redirect()->route('admin.akun-saya')
            ->with('success', 'Password berhasil diubah. Gunakan password baru saat login berikutnya.');
    }
}
