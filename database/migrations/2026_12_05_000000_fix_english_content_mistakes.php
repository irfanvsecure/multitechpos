<?php

use App\Mcp\Support\Activity;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Fixes mistakes in the English page text found while translating the site to Arabic
 * (runs before 2026_12_05_000001_import_arabic_content, so the Arabic pages are made from the fixed text).
 *
 * Each fix replaces an exact piece of HTML and does nothing when that text is not there (already fixed,
 * or changed through the MCP). A revision is kept for every changed section, so restore_section_revision
 * can undo it.
 */
return new class extends Migration
{
    /** [English page slug or '*' for every English page, find, replace] */
    private const FIXES = [
        // cut-off words
        ['dispensary-pos-software', '<li> Enhanced Operational Efficienc</li>', '<li> Enhanced Operational Efficiency</li>'],
        ['*', 'from purchase, return, damage to sa</p>', 'from purchase, return, damage to sales.</p>'],
        ['dates-shop-pos-system-in-the-uae', 'FAQs About Dates Shop &amp; Dry Fruitin UAE', 'FAQs About Dates &amp; Dry Fruit Shop POS in UAE'],

        // two sentences spliced into each other on the "Cost-Effective" card
        ['small-business-pos-uae',
            'Offer personalized promotions to retain customers and boost satisfacAffordable POS solution that delivers high performance without compromising quality.',
            'Affordable POS solution that delivers high performance without compromising quality.'],
        ['small-business-pos-uae', "without compromising quality.\n\ntion.</p>", 'without compromising quality.</p>'],
        ['small-business-pos-uae', "without compromising quality.\r\n\r\ntion.</p>", 'without compromising quality.</p>'],

        // text copied from the coffee shop page
        ['beauty-clinic-pos-software-uae',
            'Explore the powerful features of our coffee shop point of sale system designed to simplify operations and boost sales across UAE cafés.',
            'Explore the powerful features of our beauty clinic POS software, designed to simplify operations and boost sales across UAE clinics.'],

        // image alt copied from the van sales page
        ['footwear-pos-system-uae', 'alt="Van Sales Software in UAE"', 'alt="Shoe Store POS Software in UAE"'],
        ['toy-shop-pos-in-uae', 'alt="Van Sales Software in UAE"', 'alt="Toy Shop POS Software in UAE"'],

        // contact box: a phone link labelled "Email" showing the raw number
        ['pos-software-uae', '<a href="tel:{{phone_raw}}">Email</a></p>', '<a href="tel:{{phone_raw}}">Phone</a></p>'],
        ['pos-software-uae', '<p class="icon-box__text">{{phone_raw}}</p>', '<p class="icon-box__text">{{phone}}</p>'],

        // phone number linked to a chat URL pasted by mistake
        ['support-policy', '<a href="https://claude.ai/chat/37b3c114-f9b0-49c8-bfb9-d6caebc3f7a5">', '<a href="tel:{{phone_raw}}">'],

        // tailor workflow steps linked to unrelated pages (retail, restaurant, hospital ...)
        ['tailor-management', '<a href="{{base}}/retail-pos-software-uae/">Step 1 — Add the Customer</a>', 'Step 1 — Add the Customer'],
        ['tailor-management', '<a href="{{base}}/food-restaurant-pos-software-uae/">Step 2 — Create the Order</a>', 'Step 2 — Create the Order'],
        ['tailor-management', '<a href="{{base}}/service-business-pos-software-uae/">Step 3 — Track Production</a>', 'Step 3 — Track Production'],
        ['tailor-management', '<a href="{{base}}/hospital-management/">Step 4 — Bill &amp; Deliver</a>', 'Step 4 — Bill &amp; Deliver'],
        // broken links: an old WordPress /index.php/ path, and /contact without its slash (a redirect)
        ['*', '{{base}}/index.php/features/', '{{base}}/features/'],
        ['*', 'href="{{base}}/contact"', 'href="{{base}}/contact/"'],

        // the phone number shown as digits only (+971588979925): show the readable number, keep the raw one in tel: links
        ['*', '>{{phone_raw}}<', '>{{phone}}<'],
        ['*', '> {{phone_raw}}<', '> {{phone}}<'],

        // pagination copied from the old WordPress author archive: /page/2/ and /page/4/ do not exist
        ['author/multitech_admin', '<nav class="pagination"><span class="current">1</span> <a href="{{base}}/author/multitech_admin/page/2/">2</a> <span>&hellip;</span> <a href="{{base}}/author/multitech_admin/page/4/">4</a> <a href="{{base}}/author/multitech_admin/page/2/">Next </a></nav>', ''],
    ];

    /** [English post slug, find, replace]: "In this guide" links (#anchor) to headings that had no id */
    private const POST_FIXES = [
        ['gold-jewelry-pricing-uae', '<h2>The gold jewelry pricing formula</h2>', '<h2 id="pricing-formula">The gold jewelry pricing formula</h2>'],
        ['gold-jewelry-pricing-uae', '<h2>Handling the daily gold rate</h2>', '<h2 id="daily-gold-rate">Handling the daily gold rate</h2>'],
        ['gold-jewelry-pricing-uae', '<h2>Making charges: per gram, percentage or flat</h2>', '<h2 id="making-charges">Making charges: per gram, percentage or flat</h2>'],
        ['gold-jewelry-pricing-uae', '<h2>VAT on gold jewelry: retail and trade</h2>', '<h2 id="vat-on-gold">VAT on gold jewelry: retail and trade</h2>'],
        ['gold-jewelry-pricing-uae', '<h2>Rate locking for deposits and custom orders</h2>', '<h2 id="rate-locking">Rate locking for deposits and custom orders</h2>'],
        ['gold-jewelry-pricing-uae', '<h2>A POS setup checklist for gold pricing</h2>', '<h2 id="setup-checklist">A POS setup checklist for gold pricing</h2>'],
        ['gold-jewelry-pricing-uae', '<h3>Frequently asked questions</h3>', '<h3 id="gold-jewelry-pricing-uae-faq">Frequently asked questions</h3>'],

        ['pharmacy-expiry-date-management', '<h2>What FEFO means at a pharmacy counter</h2>', '<h2 id="what-is-fefo">What FEFO means at a pharmacy counter</h2>'],
        ['pharmacy-expiry-date-management', '<h2>What UAE rules say about expired stock</h2>', '<h2 id="uae-rules">What UAE rules say about expired stock</h2>'],
        ['pharmacy-expiry-date-management', '<h2>Near-expiry windows: decide before it is too late</h2>', '<h2 id="near-expiry-windows">Near-expiry windows: decide before it is too late</h2>'],
        ['pharmacy-expiry-date-management', '<h2>A pharmacy expiry date management routine</h2>', '<h2 id="expiry-routine">A pharmacy expiry date management routine</h2>'],
        ['pharmacy-expiry-date-management', '<h2>What your pharmacy software should do</h2>', '<h2 id="software-checklist">What your pharmacy software should do</h2>'],
        ['pharmacy-expiry-date-management', '<h3>Frequently asked questions</h3>', '<h3 id="pharmacy-expiry-date-management-faq">Frequently asked questions</h3>'],

        ['uae-e-invoicing-for-distributors', '<h2>Does UAE e-invoicing for distributors apply to your business?</h2>', '<h2 id="who-is-in-scope">Does UAE e-invoicing for distributors apply to your business?</h2>'],
        ['uae-e-invoicing-for-distributors', '<h2>The dates that matter for distributors</h2>', '<h2 id="key-dates">The dates that matter for distributors</h2>'],
        ['uae-e-invoicing-for-distributors', '<h2>The gap period: selling to shops that are not live yet</h2>', '<h2 id="buyer-gap">The gap period: selling to shops that are not live yet</h2>'],
        ['uae-e-invoicing-for-distributors', '<h2>What changes on the van route</h2>', '<h2 id="van-route">What changes on the van route</h2>'],
        ['uae-e-invoicing-for-distributors', '<h2>A 90-day action plan for distribution teams</h2>', '<h2 id="action-plan">A 90-day action plan for distribution teams</h2>'],
        ['uae-e-invoicing-for-distributors', '<h2>What to ask of your invoicing software</h2>', '<h2 id="software-questions">What to ask of your invoicing software</h2>'],
        ['uae-e-invoicing-for-distributors', '<h3>Frequently asked questions</h3>', '<h3 id="uae-e-invoicing-for-distributors-faq">Frequently asked questions</h3>'],
        // dead source links: the Ministry of Finance moved its files from /images/ to /wp-content/uploads/, u.ae renamed its VAT page
        ['what-makes-a-tax-invoice-valid', 'https://mof.gov.ae/images/', 'https://mof.gov.ae/wp-content/uploads/'],
        ['uae-e-invoicing-for-distributors', 'https://mof.gov.ae/images/', 'https://mof.gov.ae/wp-content/uploads/'],
        ['how-to-choose-flower-shop-pos-uae-guide', 'https://u.ae/en/information-and-services/finance-and-investment/taxation/value-added-tax-vat', 'https://u.ae/en/information-and-services/finance-and-investment/taxation/vat'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('page_sections')) {
            return;
        }

        $done = [];
        foreach (self::FIXES as [$slug, $find, $replace]) {
            $pages = Page::query()->where('slug', 'not like', 'ar/%')->where('slug', '!=', 'ar')
                ->when($slug !== '*', fn ($q) => $q->where('slug', $slug))->pluck('slug', 'id');

            $sections = PageSection::query()->whereIn('page_id', $pages->keys())->where('type', 'html')
                ->where('content', 'like', '%'.$find.'%')->get(); // "_" in the text matches itself too; str_contains below is the real check
            foreach ($sections as $section) {
                if (! str_contains((string) $section->content, $find)) {
                    continue;
                }
                Activity::revision($section, 'Fix English text mistake (before Arabic translation)');
                $section->content = str_replace($find, $replace, $section->content);
                $section->save();
                $done[] = '/'.$pages[$section->page_id].'/ section #'.$section->id.': '.mb_strimwidth(strip_tags($replace) ?: $replace, 0, 60, '…');
            }
        }

        foreach (self::POST_FIXES as [$slug, $find, $replace]) {
            $post = Post::query()->where('slug', $slug)->first();
            if (! $post || ! str_contains((string) $post->content, $find)) {
                continue;
            }
            Activity::revision($post, 'Fix English text mistake (before Arabic translation)');
            $post->content = str_replace($find, $replace, $post->content);
            $post->save();
            $done[] = '/'.$slug.'/ (post): '.mb_strimwidth($replace, 0, 60, '…');
        }

        if ($done) {
            \App\Cms\Cms::flush();
            Activity::log('update', null, null, ['fixed' => $done], 'Fixed '.count($done).' English text mistakes (migration)');
            Log::info('English content fixes: '.implode(' | ', $done));
        }
    }

    public function down(): void
    {
        // content: undo through list_section_revisions / restore_section_revision
    }
};
