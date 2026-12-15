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
}
