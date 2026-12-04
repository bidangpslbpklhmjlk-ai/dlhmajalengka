<?php

namespace Tests\Feature;

use Tests\TestCase;

class SeoMetadataTest extends TestCase
{
    /**
     * Menguji: test application pages expose complete seo metadata.
     */
    public function test_application_pages_expose_complete_seo_metadata(): void
    {
        foreach (['/', '/login'] as $path) {
            $html = $this->followingRedirects()->get($path)->assertOk()->getContent();

            $this->assertStringContainsString('<html lang="id">', $html);
            $this->assertStringContainsString('<meta name="description" content="', $html);
            $this->assertStringContainsString('<link rel="canonical" href="https://ritasisampah.vercel.app', $html);
            $this->assertStringContainsString('<meta property="og:title" content="', $html);
            $this->assertStringContainsString('<meta property="og:description" content="', $html);
            $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
            $this->assertStringContainsString('<meta property="og:url" content="https://ritasisampah.vercel.app', $html);
            $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
            $this->assertStringContainsString('<link rel="icon" href="', $html);
            $this->assertStringNotContainsString('noindex', $html);
        }
    }

    /**
     * Menguji: test robots sitemap and favicon are present and valid.
     */
    public function test_robots_sitemap_and_favicon_are_present_and_valid(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap: https://ritasisampah.vercel.app/sitemap.xml', $robots);

        $sitemapPath = public_path('sitemap.xml');
        $this->assertFileExists($sitemapPath);
        $sitemap = simplexml_load_string(file_get_contents($sitemapPath));
        $this->assertNotFalse($sitemap);
        $this->assertStringContainsString('https://ritasisampah.vercel.app/', (string) $sitemap->url[0]->loc);

        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }
}
