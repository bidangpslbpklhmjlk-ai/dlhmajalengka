<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sinkronisasi profil: frontend memakai data DB sebagai sumber tunggal.
 * Uji ini menangkap tiga akar masalah:
 *  1. Tidak ada endpoint GET profil -> web memakai snapshot localStorage.
 *  2. Update profil mencari user berdasarkan EMAIL BARU sehingga ubah email
 *     membuat baris user duplikat alih-alih memperbarui baris yang sama.
 *  3. Foto dikirim sebagai data URI dan ditulis apa adanya ke photo_path
 *     (varchar 255) -> gagal di MySQL dan bukan file gambar.
 */
class ProfileSyncTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1PX = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /** @var string[] */
    private array $createdFiles = [];

    /**
     * tearDown test lifecycle hook.
     */
    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (is_file(public_path($path))) {
                @unlink(public_path($path));
            }
        }
        parent::tearDown();
    }

    /**
     * Buat user uji untuk skenario sinkronisasi profil.
     */
    private function makeUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'fullname' => 'ADMIN AWAL',
            'email' => 'awal@dlh.go.id',
            'phone' => '0811111111',
            'password' => 'rahasia123',
            'bio' => 'Bio awal',
            'photo_path' => 'https://images.unsplash.com/foto-lama.jpg',
        ], $overrides));
    }

    /**
     * Login sebagai user uji dengan membersihkan hash sesi sebelumnya.
     */
    private function loginAs(User $user): static
    {
        // Test memakai beberapa user dalam satu sesi; hapus hash dari user
        // sebelumnya agar AuthenticateSession tidak mengira password berubah.
        session()->forget('password_hash_web');

        return $this->actingAs($user);
    }

    /**
     * Menguji: test get profile returns fresh data from database.
     */
    public function test_get_profile_returns_fresh_data_from_database(): void
    {
        $user = $this->makeUser(['fullname' => 'NAMA TERBARU DI DB', 'photo_path' => 'uploads/profile/terbaru.jpg']);

        $response = $this->loginAs($user)->getJson('/api/profile');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.fullname', 'NAMA TERBARU DI DB')
            ->assertJsonPath('user.photo', 'uploads/profile/terbaru.jpg');
    }

    /**
     * Menguji: test profile requires authenticated session.
     */
    public function test_profile_requires_authenticated_session(): void
    {
        $user = $this->makeUser();

        $this->getJson('/api/profile')->assertStatus(401);
        $this->withToken('token-palsu')->getJson('/api/profile')->assertStatus(401);

        // Sesi login hanya mengembalikan profil user pemilik sesi itu.
        $this->loginAs($user)->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('user.email', $user->email);
    }

    /**
     * Menguji: test update profile keeps same row when email changes.
     */
    public function test_update_profile_keeps_same_row_when_email_changes(): void
    {
        $user = $this->makeUser();

        $response = $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => 'ADMIN BARU',
            'email' => 'email-baru@dlh.go.id',
            'phone' => '0822222222',
            'bio' => 'Bio baru',
        ]);

        $response->assertStatus(200)->assertJsonPath('success', true);

        $this->assertSame(1, User::query()->count(), 'Ubah email tidak boleh membuat akun duplikat.');
        $fresh = $user->fresh();
        $this->assertSame('email-baru@dlh.go.id', $fresh->email);
        $this->assertSame('ADMIN BARU', $fresh->fullname);
        $this->assertSame((int) $user->id, (int) $fresh->id);
    }

    /**
     * Menguji: test update profile stores uploaded photo as file and path.
     */
    public function test_update_profile_stores_uploaded_photo_as_file_and_path(): void
    {
        $user = $this->makeUser();

        $response = $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => 'ADMIN FOTO',
            'email' => $user->email,
            'photo' => self::PNG_1PX,
        ]);

        $response->assertStatus(200)->assertJsonPath('success', true);

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->photo_path);
        $this->assertStringNotContainsString('data:image', (string) $fresh->photo_path, 'photo_path harus berisi path file, bukan data URI.');
        $this->assertLessThanOrEqual(255, strlen((string) $fresh->photo_path));

        $relative = ltrim((string) $fresh->photo_path, '/');
        $this->createdFiles[] = $relative;
        $this->assertFileExists(public_path($relative), 'File foto hasil upload harus benar-benar tersimpan.');
        $this->assertSame($relative, $response->json('user.photo'));
    }

    /**
     * Menguji: test replacing photo deletes old local file but keeps external url.
     */
    public function test_replacing_photo_deletes_old_local_file_but_keeps_external_url(): void
    {
        $user = $this->makeUser();

        // Upload pertama (file lokal)
        $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'photo' => self::PNG_1PX,
        ])->assertStatus(200);

        $firstPath = ltrim((string) $user->fresh()->photo_path, '/');
        $this->createdFiles[] = $firstPath;
        $this->assertFileExists(public_path($firstPath));

        // Ganti dengan foto baru -> file lama harus dihapus
        $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'photo' => self::PNG_1PX,
        ])->assertStatus(200);

        $secondPath = ltrim((string) $user->fresh()->photo_path, '/');
        $this->createdFiles[] = $secondPath;

        $this->assertNotSame($firstPath, $secondPath, 'Foto baru harus mendapat file baru.');
        $this->assertFileDoesNotExist(public_path($firstPath), 'File foto lama harus dihapus saat diganti.');
        $this->assertFileExists(public_path($secondPath));

        // Mengirim ulang URL eksternal tidak boleh menghapus file lokal user lain
        $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'photo' => 'https://images.unsplash.com/foto-eksternal.jpg',
        ])->assertStatus(200);

        $this->assertSame('https://images.unsplash.com/foto-eksternal.jpg', $user->fresh()->photo_path);
        $this->assertFileDoesNotExist(public_path($secondPath), 'Foto lokal lama tetap dihapus saat diganti URL eksternal.');
    }

    /**
     * Menguji: test clearing photo removes local file and uses default.
     */
    public function test_clearing_photo_removes_local_file_and_uses_default(): void
    {
        $user = $this->makeUser();

        $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'photo' => self::PNG_1PX,
        ])->assertStatus(200);

        $path = ltrim((string) $user->fresh()->photo_path, '/');
        $this->createdFiles[] = $path;
        $this->assertFileExists(public_path($path));

        // Hapus foto: file lokal dibersihkan, DB kembali ke foto default
        $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'remove_photo' => true,
        ])->assertStatus(200)
            ->assertJsonPath('user.photo', User::DEFAULT_PHOTO);

        $this->assertFileDoesNotExist(public_path($path), 'File foto harus dihapus saat foto dihapus.');
        $this->assertSame(User::DEFAULT_PHOTO, $user->fresh()->photo_path);
    }

    /**
     * Menguji: test update profile returns saved values matching database.
     */
    public function test_update_profile_returns_saved_values_matching_database(): void
    {
        $user = $this->makeUser();

        $response = $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => 'NAMA RESPONS',
            'email' => $user->email,
            'phone' => '0899999999',
            'bio' => 'Bio respons',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.id', (int) $user->id)
            ->assertJsonPath('user.fullname', 'NAMA RESPONS')
            ->assertJsonPath('user.phone', '0899999999')
            ->assertJsonPath('user.bio', 'Bio respons');

        $fresh = $user->fresh();
        $this->assertSame('NAMA RESPONS', $fresh->fullname);
        $this->assertSame('0899999999', $fresh->phone);
    }

    /**
     * Menguji: test update profile rejects invalid photo payload.
     */
    public function test_update_profile_rejects_invalid_photo_payload(): void
    {
        $user = $this->makeUser(['photo_path' => 'uploads/profile/aman.jpg']);
        $this->createdFiles[] = 'uploads/profile/aman.jpg';

        $response = $this->loginAs($user)->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'photo' => 'data:image/png;base64,INI-BUKAN-GAMBAR',
        ]);

        $response->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame('uploads/profile/aman.jpg', $user->fresh()->photo_path, 'Foto lama tidak boleh hilang saat upload tidak valid.');
    }
}
