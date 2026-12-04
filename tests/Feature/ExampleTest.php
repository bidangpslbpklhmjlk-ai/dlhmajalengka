<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Endpoint health adalah kanari kesiapan aplikasi (koneksi DB + master armada).
// RefreshDatabase membangun skema di sqlite in-memory untuk lingkungan uji.
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menguji: test the application returns a successful response.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/api/health');

        $response->assertStatus(200)->assertJsonPath('success', true);
    }
}
