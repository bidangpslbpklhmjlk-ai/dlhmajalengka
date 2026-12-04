<?php

namespace Tests\Feature;

use Tests\TestCase;

class VersionedAssetsTest extends TestCase
{
    /**
     * Menguji: test index page renders versioned local assets and pinned dependencies.
     */
    public function test_index_page_renders_versioned_local_assets_and_pinned_dependencies(): void
    {
        $response = $this->followingRedirects()->get('/');

        $response->assertOk();
        $response->assertSee('assets/css/style.css?v=', false);
        $response->assertSee('assets/js/app.js?v=', false);
        $response->assertSee('assets/js/startup-runtime.js?v=', false);
        $response->assertSee('images/logo-dlh.webp?v=', false);
        $response->assertDontSee('images/logo-dlh.png?v=', false);
        $response->assertDontSee('assets/js/app.js"></script>', false);
        $response->assertDontSee('cdn.tailwindcss.com', false);
        $response->assertSee('assets/css/tailwind.min.css?v=', false);
        $response->assertSee('lucide@1.79.0/dist/umd/lucide.min.js', false);
        $response->assertDontSee('<script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.js"></script>', false);
        $response->assertDontSee('<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>', false);
        $response->assertDontSee('@latest', false);
    }

    /**
     * Menguji: test login page renders versioned local assets and pinned dependencies.
     */
    public function test_login_page_renders_versioned_local_assets_and_pinned_dependencies(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('assets/css/style.css?v=', false);
        $response->assertSee('assets/js/auth.js?v=', false);
        $response->assertDontSee('assets/js/auth.js"></script>', false);
        $response->assertDontSee('cdn.tailwindcss.com', false);
        $response->assertSee('assets/css/tailwind.min.css?v=', false);
        $response->assertSee('lucide@1.79.0/dist/umd/lucide.min.js', false);
        $response->assertDontSee('@latest', false);
    }
}
