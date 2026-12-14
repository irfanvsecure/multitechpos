<?php

use App\Mcp\Support\Activity;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Gym POS page: its own "A Day With MultiTech" timeline (day-timeline component, English and Arabic),
 * placed after the "why switch" block, where the automatic one used to appear (that one was salon copy).
 * Also fixes the FAQ heading copied from the car wash page ("FAQ's About Car Wash POS Softwarein UAE").
 * Skips what is already there; revisions are kept for the changed text.
 */
return new class extends Migration
{
    /** [page slug, find, replace] */
    private const TEXT_FIXES = [
        ['gym-pos-software', ">FAQ's About  Car Wash POS Softwarein UAE<", '>FAQs About Gym POS Software in UAE<'],
        ['ar/gym-pos-software', '>الأسئلة الشائعة حول برنامج نقاط البيع لمغاسل السيارات في الإمارات<', '>الأسئلة الشائعة حول برنامج نقاط البيع للصالات الرياضية في الإمارات<'],
        ['car-wash-pos-software', ">FAQ's About  Car Wash POS Softwarein UAE<", '>FAQs About Car Wash POS Software in UAE<'],
    ];

    private const TIMELINES = [
        'gym-pos-software' => [
            'heading' => 'One Day at Your Gym, Running Itself',
            'highlight' => 'Gym',
            'text' => 'From the first check-in to closing time, here is what the system takes off your plate.',
            'items' => [
                ['time' => '06:00', 'title' => 'Doors open', 'text' => 'Members check in by fingerprint, RFID card or QR code, with no queue at the desk.'],
                ['time' => '09:00', 'title' => 'Renewals due', 'text' => 'Members whose plans end this week get an automatic reminder.'],
                ['time' => '12:30', 'title' => 'Lunchtime class', 'text' => 'Class bookings stop at the limit you set, so the studio never overfills.'],
                ['time' => '16:00', 'title' => 'PT sessions and shakes', 'text' => 'Personal training, supplements and drinks on one VAT invoice.'],
                ['time' => '19:00', 'title' => 'Peak hour', 'text' => 'See how many members are in and which trainers are free.'],
                ['time' => '22:00', 'title' => 'Closing up', 'text' => 'Revenue, new members and expired plans in one report, for every branch.'],
            ],
            'cta_heading' => 'Want this day at your gym?',
        ],
        'ar/gym-pos-software' => [
            'heading' => 'يوم واحد في صالتك الرياضية، يدير نفسه بنفسه',
            'highlight' => 'صالتك الرياضية',
            'text' => 'من أول تسجيل دخول حتى وقت الإغلاق، إليك ما يتولاه النظام عنك.',
            'items' => [
                ['time' => '06:00', 'title' => 'فتح الأبواب', 'text' => 'يسجّل الأعضاء دخولهم ببصمة الإصبع أو بطاقة RFID أو رمز QR، دون انتظار عند مكتب الاستقبال.'],
                ['time' => '09:00', 'title' => 'تجديدات مستحقة', 'text' => 'يصل تذكير تلقائي للأعضاء الذين تنتهي اشتراكاتهم هذا الأسبوع.'],
                ['time' => '12:30', 'title' => 'حصة وقت الغداء', 'text' => 'تتوقف حجوزات الحصص عند الحد الذي تحدده، فلا تمتلئ القاعة فوق طاقتها.'],
                ['time' => '16:00', 'title' => 'تدريب شخصي ومشروبات', 'text' => 'التدريب الشخصي والمكملات الغذائية والمشروبات في فاتورة واحدة متوافقة مع ضريبة القيمة المضافة.'],
                ['time' => '19:00', 'title' => 'ساعة الذروة', 'text' => 'اعرف عدد الأعضاء الموجودين الآن والمدربين المتاحين.'],
                ['time' => '22:00', 'title' => 'وقت الإغلاق', 'text' => 'الإيرادات والأعضاء الجدد والاشتراكات المنتهية في تقرير واحد لكل فرع.'],
            ],
            'cta_heading' => 'هل تريد هذا اليوم في صالتك الرياضية؟',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('page_sections')) {
            return;
        }
        $done = [];

        foreach (self::TEXT_FIXES as [$slug, $find, $replace]) {
            $page = Page::query()->where('slug', $slug)->first();
            $sections = $page ? PageSection::query()->where('page_id', $page->id)->where('type', 'html')->get() : collect();
            foreach ($sections as $section) {
                if (str_contains((string) $section->content, $find)) {
                    Activity::revision($section, 'FAQ heading copied from another page');
                    $section->content = str_replace($find, $replace, $section->content);
                    $section->save();
                    $done[] = '/'.$slug.'/ #'.$section->id.': '.strip_tags($replace);
                }
            }
        }

        foreach (self::TIMELINES as $slug => $attrs) {
            $page = Page::query()->where('slug', $slug)->first();
            if (! $page || PageSection::query()->where('page_id', $page->id)->where('type', 'component')->where('component', 'day-timeline')->exists()) {
                continue;
            }
            $sections = PageSection::query()->where('page_id', $page->id)->orderBy('sort_order')->get();
            // after the "why switch" block; else after the page's first text section
            $anchor = $sections->first(fn ($s) => $s->type === 'component' && $s->component === 'service-why')
                ?? $sections->first(fn ($s) => $s->type === 'html');
            if (! $anchor) {
                continue;
            }
            PageSection::query()->where('page_id', $page->id)->where('sort_order', '>', $anchor->sort_order)->increment('sort_order');
            $section = PageSection::query()->create([
                'page_id' => $page->id, 'key' => 'day-timeline', 'type' => 'component', 'component' => 'day-timeline',
                'attrs' => $attrs, 'sort_order' => $anchor->sort_order + 1, 'is_visible' => true,
            ]);
            $done[] = '/'.$slug.'/ #'.$section->id.': day-timeline added';
        }

        if ($done) {
            \App\Cms\Cms::flush();
            Activity::log('update', null, null, ['changed' => $done], 'Gym page: own day timeline, FAQ heading fixed (migration)');
            Log::info('Gym day timeline: '.implode(' | ', $done));
        }
    }

    public function down(): void
    {
        // content: remove the day-timeline section through the MCP (delete_section) if ever needed
    }
};
