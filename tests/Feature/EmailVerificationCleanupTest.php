<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\VerificationCode;
use App\Services\VerificationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regresi pembersihan verifikasi email: artefak OTP tidak boleh lagi tersedia.
 */
class EmailVerificationCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_email_artifacts_are_removed(): void
    {
        $this->assertFalse(class_exists(VerificationCodeService::class));
        $this->assertFalse(class_exists(VerificationCode::class));
        $this->assertFalse(class_exists(VerificationCodeMail::class));
        $this->assertFalse(view()->exists('emails.verification-code'));
        $this->assertFileDoesNotExist(config_path('mail.php'));
        $this->assertStringNotContainsString('MAIL_', (string) file_get_contents(base_path('.env.example')));
        $this->assertStringNotContainsString('MAIL_', (string) file_get_contents(base_path('.env.example.production')));
        $this->assertFalse(Schema::hasTable('verification_codes'));

        /** @var array<string, mixed> $services */
        $services = require config_path('services.php');
        $this->assertArrayNotHasKey('postmark', $services);
        $this->assertArrayNotHasKey('resend', $services);
        $this->assertArrayNotHasKey('ses', $services);

        // Perilaku publik: endpoint OTP lama benar-benar tidak tersedia.
        $this->postJson('/api/register/request-otp', [])->assertNotFound();
    }
}
