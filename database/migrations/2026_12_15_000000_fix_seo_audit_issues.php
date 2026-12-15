<?php

use App\Cms\Cms;
use App\Mcp\Support\Activity;
use App\Models\Download;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\SchemaBlock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Content fixes for the Semrush site audit of 15 December 2026 (the live content is edited through the MCP,
 * so each fix only touches text that is still as the audit found it).
 */
return new class extends Migration
{
    /** Arabic pages whose title was too long (over 70 characters) or still English. */
    public const TITLES = [
        'ar/accounting-software' => 'برنامج محاسبة متوافق مع الضريبة في الإمارات | MultiTech POS',
        'ar/how-to-choose-flower-shop-pos-uae-guide' => 'كيف تختار نظام نقاط بيع لمحل الزهور: 7 فحوصات | MultiTech',
        'ar/perfume-shop-pos-software-in-uae' => 'برنامج نقاط بيع لمحلات العطور في الإمارات | MultiTech POS',
        'ar/pet-shop-pos-software' => 'برنامج نقاط بيع لمحلات الحيوانات الأليفة | MultiTech POS',
        'ar/signs-upgrade-car-wash-pos-uae' => '7 علامات لترقية نظام نقاط البيع في مغسلتك | MultiTech',
        'ar/uae-e-invoicing-guide-for-retailers' => 'الفوترة الإلكترونية 2027 ونظام نقاط البيع لديك | MultiTech',
        'ar/van-sales-pos-software-buying-guide-uae' => 'دليل شراء نقاط البيع لمبيعات الشاحنات 2026 | MultiTech',
        'ar/salon-pos-systems-uae-increase-revenue' => 'نظام نقاط البيع للصالونات: طرق لزيادة الإيرادات | MultiTech',
        'ar/vat-compliant-pos-software-uae-salons' => 'نقاط بيع للصالونات متوافقة مع ضريبة الإمارات | MultiTech',
        'ar/author/multitech_admin' => 'مقالات فريق MultiTech POS | مدونة MultiTech POS',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Page::query()->exists()) {
            return; // a new database: the content import comes later
        }
        $done = [];

        foreach (self::TITLES as $slug => $title) {
            $seo = (Page::query()->where('slug', $slug)->first() ?? Post::query()->where('slug', $slug)->first())?->seo()->first();
            if ($seo && (mb_strlen((string) $seo->title) > 70 || ! preg_match('/\p{Arabic}/u', (string) $seo->title))) {
                $seo->update(['title' => $title]);
                $done[] = "title /$slug/";
            }
        }

        // SoftwareApplication without a price and rating is invalid structured data; these pages already have a Service block
        foreach (SchemaBlock::query()->where('is_active', true)->get() as $block) {
            $data = (array) $block->data;
            if (($data['@type'] ?? null) !== 'SoftwareApplication' || (isset($data['offers']) && isset($data['aggregateRating']))) {
                continue;
            }
            $hasService = SchemaBlock::query()->where('is_active', true)->where('schemable_type', $block->schemable_type)
                ->where('schemable_id', $block->schemable_id)->get()->contains(fn ($b) => ($b->data['@type'] ?? null) === 'Service');
            if ($hasService) {
                $block->update(['is_active' => false]);
                $done[] = 'schema block #'.$block->id.' off';
            }
        }

        // a source link to a Forbes article that cannot be found (403 / no search result)
        foreach ([PageSection::class, Post::class] as $model) {
            foreach ($model::query()->where('content', 'like', '%forbes.com/sites/forbesbusinesscouncil/2023/09/12/%')->get() as $row) {
                $html = $this->withoutForbes((string) $row->content);
                if ($html !== $row->content) {
                    Activity::revision($row, 'Source link that does not exist');
                    $row->update(['content' => $html]);
                    $done[] = 'forbes link '.class_basename($model).' #'.$row->id;
                }
            }
        }

        // the RestroPro button linked to /download/restropro/, which redirects back to the same page:
        // the demo form until the real installer link is saved with update_download
        if (Download::query()->where('slug', 'restropro')->where('download_url', '/download/restropro/')->update(['download_url' => '/contact/'])) {
            $done[] = 'restropro button';
        }
        foreach (PageSection::query()->where('content', 'like', '%/download/restropro/"%')->get() as $section) {
            Activity::revision($section, 'Button that linked back to its own page');
            $section->update(['content' => str_replace('{{base}}/download/restropro/"', '{{base}}{{download:restropro}}"', $section->content)]);
            $done[] = 'restropro button, section #'.$section->id;
        }

        Cms::flush();
        // the Arabic blog page: one click from every Arabic page to every Arabic post
        Artisan::call('cms:ar-import', ['slugs' => ['our-blogs']]);
        $done[] = trim(Artisan::output());

        Activity::log('update', null, null, ['fixed' => $done], 'SEO audit fixes (migration)');
        Log::info('SEO audit fixes: '.implode(' | ', $done));
    }

    public function withoutForbes(string $html): string
    {
        return preg_replace(['~, including studies referenced by <a[^>]*forbes\.com[^>]*>.*?</a>,~u',
            '~، ومنها دراسات يشير إليها <a[^>]*forbes\.com[^>]*>.*?</a>،~u'], '', $html);
    }

    public function down(): void
    {
        // content: undo through list_section_revisions / restore_section_revision
    }
};
