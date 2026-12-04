<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Kelas dasar pengujian aplikasi untuk feature/unit test.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Izinkan mass assignment di test untuk kemudahan fixture; produksi tetap guarded oleh model.
        User::unguard();
    }
}
