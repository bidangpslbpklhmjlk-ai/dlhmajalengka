<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Controller API untuk melihat dan memperbarui profil pengguna yang sedang login.
 */
class ProfileController extends Controller
{
    use ApiResponder;

    /** @var string Folder penyimpanan foto profil yang diunggah. */
    private const PHOTO_DIR = 'uploads/profile';

    /** @var int Batas ukuran maksimal foto yang diunggah (2 MB). */
    private const PHOTO_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

    /** @var array<string, string> Daftar tipe gambar yang diizinkan beserta ekstensi filenya. */
    private const PHOTO_MIMES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Mengambil data profil pengguna yang sedang login.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->ok([
            'success' => true,
            'user' => $this->profilePayload($user),
        ]);
    }

    /**
     * Memperbarui data profil pengguna yang sedang login.
     */
    public function update(ProfileRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $user = $request->user();

            $fullname = strtoupper(trim((string) ($data['fullname'] ?? '')));
            $email = strtolower(trim((string) ($data['email'] ?? '')));
            $phone = trim((string) ($data['phone'] ?? ''));
            $bio = trim((string) ($data['bio'] ?? ''));

            $emailTaken = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('id', '!=', $user->id)
                ->exists();
            if ($emailTaken) {
                return $this->fail('Email sudah digunakan oleh akun lain.', 409);
            }

            $photoInput = ($data['remove_photo'] ?? false) ? '' : ($data['photo'] ?? $user->photo_path);
            [$storedPhoto, $photoError] = $this->normalizeProfilePhoto($photoInput, $user->id);
            if ($storedPhoto === false) {
                return $this->fail($photoError ?: 'Format foto profil tidak valid.', 422);
            }

            $oldPhoto = $user->photo_path;

            $user->fullname = $fullname;
            $user->email = $email;
            $user->phone = $phone;
            $user->bio = $bio;
            $user->photo_path = $storedPhoto;
            $user->save();

            // Hapus file foto lokal lama HANYA setelah baris DB tersimpan.
            if ($storedPhoto !== false && $storedPhoto !== $oldPhoto) {
                $this->deleteLocalPhoto($oldPhoto);
            }

            return $this->ok([
                'success' => true,
                'message' => 'Profil berhasil diperbarui di database MySQL!',
                'user' => $this->profilePayload($user->refresh()),
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal menyimpan profil. Silakan coba lagi.');
        }
    }

    /**
     * Membentuk payload profil yang aman untuk dikirim ke frontend.
     *
     * @return array<string, mixed>
     */
    private function profilePayload(User $user): array
    {
        return [
            'id' => (int) $user->id,
            'fullname' => $user->fullname,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'bio' => $user->bio ?? '',
            'photo' => $user->photo_path ?: User::DEFAULT_PHOTO,
            'role' => $user->role ?: User::ROLE_USER,
        ];
    }

    /**
     * Simpan foto profil sebagai file lokal; tolak data URI mentah.
     *
     * @return array{0:string|false,1:string|null}
     */
    private function normalizeProfilePhoto(mixed $photo, int $userId): array
    {
        if ($photo === null) {
            return [User::DEFAULT_PHOTO, null];
        }

        if (! is_string($photo)) {
            return [false, 'Format foto profil tidak valid.'];
        }

        $photo = trim($photo);

        if ($photo === '') {
            return [User::DEFAULT_PHOTO, null];
        }

        // Bukan upload baru: hanya terima path upload lokal atau URL host terpercaya.
        if (! str_starts_with($photo, 'data:')) {
            if (! $this->isAllowedPhotoReference($photo)) {
                return [false, 'Format foto profil tidak valid.'];
            }

            return [mb_substr($photo, 0, 255), null];
        }

        if (! preg_match('/^data:(image\/[a-z+.-]+);base64,(.+)$/is', $photo, $matches)) {
            return [false, 'Format foto profil tidak valid.'];
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            return [false, 'File foto profil tidak dapat dibaca.'];
        }

        if (strlen($binary) > self::PHOTO_MAX_BYTES) {
            return [false, 'Ukuran foto profil maksimal 2 MB.'];
        }

        $info = @getimagesizefromstring($binary);
        $extension = $info ? (self::PHOTO_MIMES[$info['mime'] ?? ''] ?? null) : null;
        if (! $extension) {
            return [false, 'File foto harus berupa gambar PNG, JPG, WEBP, atau GIF.'];
        }

        $dir = public_path(self::PHOTO_DIR);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return [false, 'Folder penyimpanan foto profil tidak dapat dibuat.'];
        }

        $filename = sprintf('profile_%d_%s_%s.%s', (int) $userId, date('YmdHis'), bin2hex(random_bytes(5)), $extension);
        if (@file_put_contents($dir.'/'.basename($filename), $binary) === false) {
            return [false, 'File foto profil gagal disimpan.'];
        }

        return [self::PHOTO_DIR.'/'.$filename, null];
    }

    /** Batasi referensi foto pada path upload lokal dan host HTTPS yang dikenal. */
    private function isAllowedPhotoReference(string $photo): bool
    {
        if ($photo === User::DEFAULT_PHOTO) {
            return true;
        }

        $relative = ltrim($photo, '/');
        if (str_starts_with($relative, self::PHOTO_DIR.'/') && ! str_contains($relative, '..')) {
            return true;
        }

        $parts = parse_url($photo);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return false;
        }

        $trustedHosts = ['images.unsplash.com', (string) parse_url((string) config('app.url'), PHP_URL_HOST)];
        $host = strtolower((string) $parts['host']);

        return in_array($host, array_filter($trustedHosts), true);
    }

    /** Hapus file foto lama, terbatas pada folder upload profil. */
    private function deleteLocalPhoto(?string $path): void
    {
        if (! $path || str_starts_with($path, 'data:')) {
            return;
        }

        $relative = ltrim($path, '/');
        if (! str_starts_with($relative, self::PHOTO_DIR.'/') || str_contains($relative, '..')) {
            return;
        }

        $absolute = public_path($relative);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}
