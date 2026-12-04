<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pengujian bahwa setiap halaman User memiliki path dan view sendiri.
 */
class UserPageRoutesTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{route: string, path: string, view: string, section: string}> */
    private const PAGES = [
        ['route' => 'app.user.dashboard', 'path' => '/user/dashboard', 'view' => 'pages.user-dashboard', 'section' => 'section-analytics'],
        ['route' => 'app.user.form', 'path' => '/user/form', 'view' => 'pages.user-form', 'section' => 'section-form'],
        ['route' => 'app.user.riwayat', 'path' => '/user/riwayat', 'view' => 'pages.user-riwayat', 'section' => 'section-history'],
        ['route' => 'app.user.akumulasi', 'path' => '/user/akumulasi', 'view' => 'pages.user-akumulasi', 'section' => 'section-monthly'],
    ];

    public function test_each_user_page_has_its_own_route_and_view(): void
    {
        $user = User::factory()->create();

        foreach (self::PAGES as $page) {
            $this->assertTrue(Route::has($page['route']), "Rute {$page['route']} belum terdaftar.");

            $this->actingAs($user)
                ->get($page['path'])
                ->assertOk()
                ->assertViewIs($page['view'])
                ->assertSee($page['section'], false);
        }
    }

    public function test_root_redirects_user_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect('/user/dashboard');
    }

    public function test_root_redirects_admin_to_admin_users(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect('/admin/users');
    }

    public function test_legacy_tab_query_redirects_to_matching_page(): void
    {
        $user = User::factory()->create();
        $legacyTargets = [
            'analytics' => '/user/dashboard',
            'form' => '/user/form',
            'history' => '/user/riwayat',
            'monthly' => '/user/akumulasi',
            'tidak-ada' => '/user/dashboard',
        ];

        foreach ($legacyTargets as $tab => $expectedPath) {
            $this->actingAs($user)
                ->get('/?tab='.$tab)
                ->assertRedirect($expectedPath);
        }
    }

    public function test_admin_legacy_tab_query_still_redirects_to_admin_users(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        foreach (['analytics', 'form', 'history', 'monthly', 'tidak-ada'] as $tab) {
            $this->actingAs($admin)
                ->get('/?tab='.$tab)
                ->assertRedirect('/admin/users');
        }
    }

    public function test_user_page_without_session_still_returns_page(): void
    {
        $this->get('/user/form')
            ->assertOk()
            ->assertViewIs('pages.user-form')
            ->assertSee('section-form', false);
    }

    public function test_user_navigation_uses_paths_and_marks_active_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/user/riwayat')
            ->assertOk()
            ->assertSee('href="'.url('/user/dashboard').'"', false)
            ->assertSee('href="'.url('/user/form').'"', false)
            ->assertSee('href="'.url('/user/riwayat').'"', false)
            ->assertSee('href="'.url('/user/akumulasi').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee("window.SIPERIT_ACTIVE_PAGE = 'history'", false)
            ->assertSee("analytics: '".route('app.user.dashboard')."'", false)
            ->assertSee("form: '".route('app.user.form')."'", false)
            ->assertSee("history: '".route('app.user.riwayat')."'", false)
            ->assertSee("monthly: '".route('app.user.akumulasi')."'", false);

        $response->assertSee('href="'.url('/user/riwayat').'" aria-current="page"', false);
    }

    public function test_legacy_tab_redirect_keeps_other_query_parameters(): void
    {
        $this->get('/?tab=form&edit=period_12')
            ->assertRedirect('/user/form?edit=period_12');
    }

    public function test_admin_logo_link_returns_to_manajemen_akun(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();

        $response->assertSee('href="'.url('/admin/users').'" aria-label="Kembali ke Manajemen Akun"', false)
            ->assertSee('href="'.url('/admin/users').'" aria-current="page"', false)
            ->assertDontSee('aria-label="Kembali ke Dashboard"', false)
            ->assertDontSee("onclick=\"return handleUserPageLink(event, 'analytics')\"", false);
    }

    public function test_regular_user_logo_link_returns_to_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/user/riwayat')
            ->assertOk();

        $response->assertSee('href="'.url('/user/dashboard')."\" onclick=\"return handleUserPageLink(event, 'analytics')\" aria-label=\"Kembali ke Dashboard\"", false)
            ->assertDontSee('aria-label="Kembali ke Manajemen Akun"', false);
    }
}
