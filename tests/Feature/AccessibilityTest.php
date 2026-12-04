<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    /**
     * Menguji: test login form fields have programmatic labels.
     */
    public function test_login_form_fields_have_programmatic_labels(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        foreach ([
            'login-identifier',
            'login-password',
        ] as $fieldId) {
            $this->assertStringContainsString('for="'.$fieldId.'"', $html, 'Label untuk '.$fieldId.' tidak ditemukan.');
        }

        $this->assertSame(1, substr_count($html, '<h1'));
    }

    /**
     * Menguji: test dialogs and feedback have accessible semantics.
     */
    public function test_dialogs_and_feedback_have_accessible_semantics(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('role="dialog"', false);
        $response->assertSee('aria-modal="true"', false);
        $response->assertSee('aria-label="Peringatan Keamanan"', false);
    }

    /**
     * Menguji: test dashboard has skip link named tabs and live feedback.
     */
    public function test_dashboard_has_skip_link_named_tabs_and_live_feedback(): void
    {
        $html = $this->followingRedirects()->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="#main-content"', $html);
        $this->assertStringContainsString('id="main-content"', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));

        $this->assertStringContainsString('role="group" aria-label="Navigasi bagian dashboard"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringNotContainsString('aria-controls="section-', $html);
        $this->assertStringNotContainsString('aria-pressed="', $html);

        foreach (['Dashboard', 'Form Input Periode', 'Riwayat Periode', 'Akumulasi'] as $label) {
            $this->assertStringContainsString('<span>'.$label.'</span>', $html);
        }
    }
}
