<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SingleLoginManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->max(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_admin' => false,
            'approved_at' => null,
        ]);

        return redirect()->route('login')
            ->with('status', 'Pendaftaran berhasil dikirim. Silakan menunggu persetujuan admin sebelum masuk.');
    }

    public function login(Request $request, SingleLoginManager $singleLogin)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi petugas tidak sesuai.',
            ])->onlyInput('email');
        }

        if (! $user->approved_at) {
            return back()->withErrors([
                'email' => 'Akun Anda masih menunggu persetujuan admin.',
            ])->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));

        if (! $singleLogin->acquire($user, $request->session()->getId())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun sedang digunakan pada sesi lain. Silakan coba lagi setelah pengguna tersebut keluar atau sesinya berakhir.',
            ])->onlyInput('email');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.forgot-password');
    }

    public function resetPassword(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->max(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'email.exists' => 'Email tersebut tidak ditemukan pada akun petugas.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('login')->with(
            'status',
            'Kata sandi berhasil direset. Silakan masuk menggunakan kata sandi baru.'
        );
    }

    public function logout(Request $request)
    {
        if ($user = $request->user()) {
            app(SingleLoginManager::class)->release($user, $request->session()->getId());
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
