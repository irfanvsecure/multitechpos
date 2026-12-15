<?php

use App\Cms\Cms;
use App\Mcp\Support\Activity;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * What the second Semrush audit of 15 December 2026 still lists and that lives in the content: one title over
 * 70 characters, a source link that blocks crawlers (403) and industry pages that no hub page links to.
 * Like the first one, each fix only touches text that is still as the audit found it.
 */
return new class extends Migration
{
    public const BLOG_TITLE = 'مدونة نقاط البيع والضريبة والتجزئة في الإمارات | MultiTech';

    public const OLD_SOURCE = 'https://rulebook.centralbank.ae/en/rulebook/retail-payment-services-and-card-schemes-regulation';

    /** The Central Bank's own announcement of the same regulation; this host answers crawlers. */
    public const NEW_SOURCE = 'https://centralbank.ae/media/2s0n1l0y/cbuae-issues-retail-payment-services-and-card-schemes-regulation-en.pdf';

    /** New cards on the industries page: slug => [icon, English title, English text, Arabic title, Arabic text] */
    public const CARDS = [
        'digital-dining-pos-software' => ['cash-register-1.webp', 'Digital Dining POS',
            'Take table orders, send them to the kitchen display and bill guests quickly with a digital dining POS for restaurants and cafés.',
            'نظام نقاط بيع للمطاعم الرقمية',
            'استقبل طلبات الطاولات وأرسلها إلى شاشة المطبخ وأصدر الفواتير بسرعة عبر نظام نقاط بيع رقمي للمطاعم والمقاهي.'],
        'cafeteria-pos-software-systems' => ['bill-1.webp', 'Cafeteria POS',
            'Serve queues faster and keep track of stock, tables and loyalty with a POS system made for cafeterias and quick-service eateries.',
            'نظام نقاط بيع للكافيتريات',
            'اخدم الطوابير بسرعة أكبر وتابع المخزون والطاولات والولاء عبر نظام نقاط بيع مصمم للكافيتريات ومطاعم الخدمة السريعة.'],
        'footwear-pos-system-uae' => ['barcode-1.webp', 'Footwear POS',
            'Track shoes by size, colour and width, bill by barcode and handle exchanges easily with a POS system for footwear stores.',
            'نظام نقاط بيع لمحلات الأحذية',
            'تتبع الأحذية حسب المقاس واللون والعرض، وأصدر الفواتير بالباركود، وتعامل مع الاستبدال بسهولة عبر نظام نقاط بيع لمحلات الأحذية.'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Page::query()->exists()) {
            return; // a new database: the content import comes later
        }
        $done = [];

        $seo = Page::query()->where('slug', 'ar/our-blogs')->first()?->seo()->first();
        if ($seo && mb_strlen((string) $seo->title) > 70) {
            $seo->update(['title' => self::BLOG_TITLE]);
            $done[] = 'title /ar/our-blogs/';
        }

        foreach ([PageSection::class, Post::class] as $model) {
            foreach ($model::query()->where('content', 'like', '%'.self::OLD_SOURCE.'"%')->get() as $row) {
                Activity::revision($row, 'Source link that blocks crawlers');
                $row->update(['content' => str_replace(self::OLD_SOURCE.'"', self::NEW_SOURCE.'"', $row->content)]);
                $done[] = 'central bank link '.class_basename($model).' #'.$row->id;
            }
        }

        foreach (['' => 'more-pos-industries', 'ar/' => 'ar/more-pos-industries'] as $prefix => $slug) {
            foreach (Page::query()->where('slug', $slug)->first()?->sections ?? [] as $section) {
                $html = $this->withCards((string) $section->content, $prefix);
                if ($html !== (string) $section->content) {
                    Activity::revision($section, 'Cards for industry pages that had no link');
                    $section->update(['content' => $html]);
                    $done[] = "cards /$slug/";
                }
            }
        }

        Cms::flush();
        Activity::log('update', null, null, ['fixed' => $done], 'SEO audit leftovers (migration)');
        Log::info('SEO audit leftovers: '.implode(' | ', $done));
    }

    /** Adds a row of cards under the last row of the industry grid, for published pages the grid does not link to yet. */
    public function withCards(string $html, string $prefix): string
    {
        $end = strrpos($html, '    <div class="text-center"><a href="tel:');
        if ($end === false || ! str_contains($html, '/'.$prefix.'perfume-shop-pos-software-in-uae/"')) {
            return $html;
        }
        $cards = '';
        foreach (self::CARDS as $slug => [$icon, $en, $enText, $ar, $arText]) {
            if (str_contains($html, '/'.$prefix.$slug.'/"') || ! Page::query()->where('slug', $prefix.$slug)->where('status', 'published')->exists()) {
                continue;
            }
            [$title, $text, $more] = $prefix === 'ar/' ? [$ar, $arText, 'عرض المزيد'] : [$en, $enText, 'View more'];
            $url = '{{base}}/'.$prefix.$slug.'/';
            $cards .= <<<HTML
                  <div class="stack justify-center card p-20">
                    <img src="{{base}}/images/2025/12/$icon" alt="" class="img" width="80" height="80" loading="lazy">
                    <div class="icon-box text-center">
                      <p class="icon-box__title"><a href="$url">$title</a></p>
                      <p class="icon-box__text">$text</p>
                    </div>
                    <div class="text-center"><a href="$url" class="btn btn--sm">$more <i class="fas fa-arrow-right"></i></a></div>
                  </div>

            HTML;
        }

        return $cards === '' ? $html : substr($html, 0, $end)."    <div class=\"cols cols-3\">\n".$cards."    </div>\n".substr($html, $end);
    }

    public function down(): void
    {
        // content: undo through list_section_revisions / restore_section_revision
    }
};
