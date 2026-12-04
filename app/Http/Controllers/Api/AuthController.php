<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\PeriodClosureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menangani autentikasi sesi pengguna.
 *
 * Sistem menggunakan closed registration: akun dibuat dan dikelola Administrator.
 */
class AuthController extends Controller
{
    use ApiResponder;

    /**
     * Memverifikasi pengguna lalu membuat sesi login Laravel.
     */
    public function login(LoginRequest $request, PeriodClosureService $closureService): JsonResponse
    {
        try {
            $data = $request->json()->all();
            $email = strtolower(trim((string) ($data['email'] ?? '')));
            $password = (string) ($data['password'] ?? '');

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            // Selalu jalankan verifikasi hash (dummy bila user tidak ada) agar
            // respons dan timing tidak mengonfirmasi keberadaan akun.
            $storedHash = $user?->password ?: Hash::make('siperit-dummy-password');
            $passwordValid = Hash::check($password, $storedHash);

            if (! $user || ! $passwordValid) {
                Log::warning('Login SIPERIT gagal', [
                    'email_hash' => hash('sha256', $email),
                    'ip' => $request->ip(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                ]);

                return $this->fail('Email atau password yang Anda masukkan salah.', 401);
            }

            if ($user->isDisabled()) {
                Log::warning('Login SIPERIT ditolak: akun dinonaktifkan', [
                    'user_id' => $user->id,
                    'ip' => $request->ip(),
                ]);

                return $this->fail('Akun Anda dinonaktifkan. Hubungi administrator untuk bantuan.', 403);
            }

            $this->closeOverduePeriodsFor($user, $closureService);

            // Sesi baru + regenerasi ID melindungi dari session fixation.
            Auth::login($user);
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->saveQuietly();

            return $this->ok([
                'success' => true,
                'message' => 'Login berhasil!',
                'user' => $this->userPayload($user, $user->bio ?: 'Pengelola Ritasi Sampah DLH Kab. Majalengka', $user->photo_path ?: User::DEFAULT_PHOTO),
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Terjadi kesalahan server. Silakan coba lagi.');
        }
    }

    /**
     * Mengembalikan status sesi login dan data pengguna saat ini.
     */
    public function session(Request $request, PeriodClosureService $closureService): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->isDisabled()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->ok([
                'success' => true,
                'authenticated' => false,
                'user' => null,
                'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
            ]);
        }

        if ($user) {
            $this->closeOverduePeriodsFor($user, $closureService);
        }

        return $this->ok([
            'success' => true,
            'authenticated' => $user !== null,
            'user' => $user === null
                ? null
                : $this->userPayload($user, $user->bio ?: 'Pengelola Ritasi Sampah DLH Kab. Majalengka', $user->photo_path ?: User::DEFAULT_PHOTO),
        ]);
    }

    /**
     * Mengeluarkan pengguna dari sistem dan mengakhiri sesi login.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->ok([
            'success' => true,
            'message' => 'Sesi login berakhir.',
        ]);
    }

    /**
     * Menyusun data pengguna dengan format yang dibutuhkan frontend.
     *
     * @return array<string, mixed>
     */
    private function userPayload(User $user, string $bio, mixed $photo): array
    {
        return [
            'id' => (int) $user->id,
            'fullname' => $user->fullname,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'bio' => $bio,
            'photo' => $photo,
            'role' => $user->role ?: User::ROLE_USER,
            'is_disabled' => (bool) $user->is_disabled,
        ];
    }

    private function closeOverduePeriodsFor(User $user, PeriodClosureService $closureService): void
    {
        if (! $user->isAdmin()) {
            $closureService->closeOverdue((int) $user->id);
        }
    }
}
