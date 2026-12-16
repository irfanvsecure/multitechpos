<?php

namespace Tests\Feature;

use App\Cms\Cms;
use App\Cms\Locale;
use App\Mcp\Support\Render;
use App\Models\Page;
use Tests\Support\LoadsSiteContent;
use Tests\TestCase;

class SeoAuditTest extends TestCase
{
    use LoadsSiteContent;

    public function test_minified_files_match_their_source(): void
    {
        foreach (json_decode(file_get_contents(base_path('minified.json')), true) as $file => $hash) {
            $source = str_replace("\r\n", "\n", file_get_contents(public_path($file)));
            $this->assertSame($hash, md5($source), "$file changed: run npm run build:min and raise ?v= in layouts/app.blade.php");
        }
    }

    public function test_arabic_links_skip_the_redirect_until_the_arabic_page_exists(): void
    {
        $this->loadSiteContent();
        $html = '<a href="/ar/contact/#form">x</a> <a href="/ar/nothing/">y</a>';
        $this->assertSame('<a href="/contact/#form">x</a> <a href="/ar/nothing/">y</a>', Locale::directLinks($html));

        Page::query()->create(['slug' => 'ar/contact', 'path' => '/ar/contact/', 'name' => 'اتصل', 'page_type' => Page::query()->value('page_type'), 'status' => 'published']);
        Cms::flush();
        $this->assertSame($html, Locale::directLinks($html));
    }

    public function test_blog_page_links_to_every_post(): void
    {
        $this->loadSiteContent();
        $this->assertNotEmpty($this->posts);
        $html = Render::full(Page::query()->where('slug', 'our-blogs')->firstOrFail());
        foreach ($this->posts as $slug) {
            $this->assertStringContainsString('/'.$slug.'/"', $html);
        }
    }

    public function test_industry_cards_are_added_once_and_only_for_published_pages(): void
    {
        $this->pages = ['', 'by-industry', 'more-pos-industries', 'digital-dining-pos-software', 'footwear-pos-system-uae'];
        $this->loadSiteContent();
        $migration = require database_path('migrations/2026_12_15_000001_fix_seo_audit_leftovers.php');
        $migration->up();
        $migration->up();
        $html = Render::full(Page::query()->where('slug', 'more-pos-industries')->firstOrFail());
        $this->assertSame(2, substr_count($html, '/digital-dining-pos-software/"'));
        $this->assertSame(2, substr_count($html, '/footwear-pos-system-uae/"'));
        $this->assertStringNotContainsString('/cafeteria-pos-software-systems/"', $html);
    }

    public function test_whatsapp_links_are_not_in_the_html_for_crawlers(): void
    {
        $this->loadSiteContent();
        foreach (['/', '/retail-pos-software-uae/', '/what-makes-a-tax-invoice-valid/'] as $url) {
            $response = $this->withoutMiddleware(\App\Http\Middleware\AddTrailingSlash::class)->get($url); // the test client drops the last slash
            $this->assertSame(200, $response->status(), $url.' -> '.$response->headers->get('Location'));
            $html = $response->getContent();
            $this->assertStringNotContainsString(' href="https://wa.me', $html);
            $this->assertStringContainsString('href="/contact/" data-href="https://wa.me/', $html);
        }
    }
}
