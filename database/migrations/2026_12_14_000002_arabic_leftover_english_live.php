<?php

use App\Mcp\Support\Activity;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * English text left on the live Arabic pages and posts: written on the English pages (through the MCP)
 * after the translations were made, so the Arabic copies kept it in English. Found by scanning the live
 * /ar/ pages on 2026-12-14.
 *
 * Each entry is one whole text node (the text between two tags); sentences around a link are split into
 * the part before the link, the link text and the part after, so links and markup stay where they are.
 * Spaces, line breaks, &nbsp; and &amp; / ’ written as entities may differ in the stored HTML.
 * Nothing happens where the text is not there. Revisions are kept.
 */
return new class extends Migration
{
    /** Arabic page or post slug => [English text node => Arabic] */
    public const TEXTS = [
        'ar' => [
            'Areas We Serve' => 'المناطق التي نخدمها',
            'POS Software Across' => 'برنامج نقاط البيع في',
            'All 7 Emirates' => 'الإمارات السبع كلها',
            'One team, one system and the same local support, wherever your business is in the UAE. Pick your emirate to see how MultiTech POS works there.' => 'فريق واحد ونظام واحد والدعم المحلي نفسه، أينما كان نشاطك في الإمارات. اختر إمارتك لترى كيف يعمل MultiTech POS هناك.',
            'Abu Dhabi' => 'أبوظبي',
            'Set up and supported by our own team in Musaffah, for retail shops, restaurants and baqalas.' => 'يتولى فريقنا في مصفح التركيب والدعم، لمحلات التجزئة والمطاعم والبقالات.',
            'Dubai' => 'دبي',
            'Fast billing and VAT invoices for busy Dubai shops, restaurants and salons.' => 'فوترة سريعة وفواتير ضريبة القيمة المضافة لمحلات دبي ومطاعمها وصالوناتها المزدحمة.',
            'Sharjah' => 'الشارقة',
            'Software only, so it runs on the touch screen, printer and scanner you already own.' => 'برنامج فقط، فيعمل على الشاشة اللمسية والطابعة والماسح الضوئي التي تملكها بالفعل.',
            'Ajman' => 'عجمان',
            'Easy, affordable POS for new shops, traders and wholesalers starting out in Ajman.' => 'نظام نقاط بيع سهل وبسعر مناسب للمحلات الجديدة والتجار وتجار الجملة الذين يبدؤون في عجمان.',
            'Umm Al Quwain' => 'أم القيوين',
            'Try the free Windows version first, for mainland shops and UAQ Free Trade Zone companies.' => 'جرّب نسخة Windows المجانية أولًا، لمحلات البر الرئيسي وشركات المنطقة الحرة في أم القيوين.',
            'Ras Al Khaimah' => 'رأس الخيمة',
            'Point of sale for RAK hotels, resorts, restaurants and RAKEZ free zone businesses.' => 'نقاط بيع لفنادق رأس الخيمة ومنتجعاتها ومطاعمها وشركات المنطقة الحرة RAKEZ.',
            'Fujairah' => 'الفجيرة',
            'Keeps billing when the internet drops, from Dibba groceries to Al Aqah resorts.' => 'يواصل الفوترة عند انقطاع الإنترنت، من بقالات دبا إلى منتجعات العقة.',
        ],
        'ar/accounting-software' => [
            'MultiTech delivers Accounting Software in UAE built for businesses that need accuracy, compliance, and real visibility into their books. As a leading provider of online accounting software across the Emirates, our platform combines bookkeeping,' => 'تقدم MultiTech برنامج محاسبة في الإمارات مصممًا للشركات التي تحتاج إلى الدقة والامتثال ورؤية حقيقية لدفاترها. وبصفتنا مزودًا رائدًا لبرامج المحاسبة عبر الإنترنت في الإمارات، تجمع منصتنا بين مسك الدفاتر،',
            'invoicing' => 'الفوترة',
            ', and reporting in one integrated ERP, fully FTA-approved and designed for seamless VAT compliance, guaranteeing accurate tax reporting across every Emirate.' => '، والتقارير في نظام ERP متكامل واحد، معتمد بالكامل من الهيئة الاتحادية للضرائب ومصمم لامتثال سلس لضريبة القيمة المضافة، بما يضمن تقارير ضريبية دقيقة في كل إمارة.',
        ],
        'ar/dates-shop-pos-system-in-the-uae' => [
            'MultiTech dates shop POS software helps UAE retailers to optimize operations and reduce manual errors. It integrates smoothly with Android tablets,' => 'يساعد برنامج نقاط البيع من MultiTech لمحلات التمور تجار التجزئة في الإمارات على تحسين العمليات وتقليل الأخطاء اليدوية. ويتكامل بسلاسة مع أجهزة Android اللوحية،',
            'smartphones' => 'الهواتف الذكية',
            'and Point Of Sale peripherals without selling hardware. Automate' => 'وملحقات نقاط البيع، دون أن نبيع الأجهزة. اعتمد',
            'paperless billing' => 'الفوترة الإلكترونية',
            ', track transactions in real time, manage stock and run customer loyalty programs effortlessly.' => '، وتتبّع المعاملات لحظة بلحظة، وأدِر المخزون، وشغّل برامج ولاء العملاء بسهولة.',
        ],
        'ar/distribution-management' => [
            'As a leading distribution management software provider serving Dubai, Abu Dhabi, and Sharjah, MultiTech helps you digitise the entire workflow so your team spends less time firefighting and more time growing. Traders who also sell from a shop counter can add our' => 'بصفتها مزودًا رائدًا لبرامج إدارة التوزيع في دبي وأبوظبي والشارقة، تساعدك MultiTech على رقمنة سير العمل بالكامل، فيقضي فريقك وقتًا أقل في معالجة الأزمات ووقتًا أكثر في النمو. ويمكن للتجار الذين يبيعون أيضًا من منضدة المحل إضافة',
            'Sharjah point of sale software' => 'برنامج نقاط البيع لدينا في الشارقة',
            'to the same system.' => 'إلى النظام نفسه.',
            'The financial upside is just as clear.' => 'والمكاسب المالية واضحة بالقدر نفسه.',
            'Automated invoicing' => 'الفوترة الآلية',
            'and integrated cash-flow tracking tighten your invoice-to-cash cycle, while transparent procurement strengthens supplier relationships and steadies payment terms. Leadership gains real-time dashboards that turn raw activity into smart decisions, so growth planning rests on facts rather than instinct. Over time, automation frees your managers from daily firefighting and lets them focus on scaling the business.' => 'وتتبّع التدفق النقدي المتكامل يختصران دورة التحصيل من الفاتورة إلى النقد، بينما تعزز الشفافية في المشتريات العلاقات مع الموردين وتثبّت شروط الدفع. وتحصل الإدارة على لوحات معلومات لحظية تحوّل النشاط اليومي إلى قرارات ذكية، فتقوم خطط النمو على الحقائق لا على الحدس. ومع الوقت، تحرر الأتمتة مديريك من معالجة الأزمات اليومية وتتيح لهم التركيز على توسيع الأعمال.',
        ],
        'ar/enterprise-pos-uae' => [
            'Built for scalability, the platform lets you add new branches, warehouses, or kiosks without rebuilding infrastructure. Whether you’re' => 'صُممت المنصة لتتوسع معك، فتتيح لك إضافة فروع أو مستودعات أو أكشاك جديدة دون إعادة بناء البنية التحتية. وسواء كنت',
            'expanding into Sharjah' => 'تتوسع في الشارقة',
            ', opening in JLT, or launching a new mall concept in Abu Dhabi, deployment takes days, not months.' => '، أو تفتتح فرعًا في أبراج بحيرات جميرا، أو تطلق مفهومًا جديدًا في أحد مراكز التسوق في أبوظبي، فإن التشغيل يستغرق أيامًا لا شهورًا.',
            'Multi-currency handling, automated VAT calculation,' => 'التعامل مع عملات متعددة، والحساب الآلي لضريبة القيمة المضافة،',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            'and audit-ready transaction logs make it a strategic choice for enterprises focused on operational excellence and regulatory readiness across all seven Emirates.' => 'وسجلات معاملات جاهزة للتدقيق، كلها تجعله خيارًا استراتيجيًا للمؤسسات التي تركز على التميز التشغيلي والجاهزية التنظيمية في الإمارات السبع.',
        ],
        'ar/features' => [
            'New Feature' => 'ميزة جديدة',
            'E-Invoicing Software Built Into Your POS' => 'برنامج الفوترة الإلكترونية مدمج في نظام نقاط البيع',
            'Get ready for the UAE e-invoicing mandate. MultiTech POS creates FTA-ready e-invoices for your B2B and B2G sales and sends them to your accredited service provider. SMEs must appoint an ASP by 31 March 2027.' => 'استعد لإلزامية الفوترة الإلكترونية في الإمارات. ينشئ MultiTech POS فواتير إلكترونية جاهزة لمتطلبات الهيئة الاتحادية للضرائب لمبيعاتك بين الشركات (B2B) وللجهات الحكومية (B2G)، ويرسلها إلى مزود الخدمة المعتمد لديك. ويجب على الشركات الصغيرة والمتوسطة تعيين مزود خدمة معتمد (ASP) بحلول 31 مارس 2027.',
            'Explore E-Invoicing Software' => 'استكشف برنامج الفوترة الإلكترونية',
        ],
        'ar/gold-shop-pos-software' => [
            'Fast & Accurate Billing: Serve customers quickly with' => 'فوترة سريعة ودقيقة: اخدم عملاءك بسرعة باستخدام أدوات',
            'automated billing' => 'الفوترة الآلية',
            'tools that eliminate human errors.' => 'التي تقضي على الأخطاء البشرية.',
        ],
        'ar/hospital-management' => [
            'MultiTech delivers a comprehensive hospital management system software in Dubai and across the UAE, designed to streamline operations for clinics,' => 'تقدم MultiTech برنامجًا شاملًا لإدارة المستشفيات في دبي وفي أنحاء الإمارات، مصممًا لتبسيط العمليات في العيادات،',
            'medical spas' => 'المنتجعات الطبية',
            'and polyclinics of all sizes. As a leading ERP-based clinic administration software, it enables healthcare providers to automate patient registration, appointment scheduling, billing, inventory, and reporting within a unified platform. The solution supports fully' => 'والمجمعات الطبية بجميع أحجامها. وبصفته برنامجًا رائدًا لإدارة العيادات قائمًا على ERP، يتيح لمقدمي الرعاية الصحية أتمتة تسجيل المرضى وجدولة المواعيد والفوترة والمخزون والتقارير ضمن منصة موحدة. ويدعم الحل بالكامل',
            'paperless billing workflows' => 'إجراءات الفوترة الإلكترونية',
            ', reducing manual effort and improving operational efficiency.' => '، مما يقلل الجهد اليدوي ويحسّن الكفاءة التشغيلية.',
        ],
        'ar/how-to-choose-flower-shop-pos-uae-guide' => [
            'This matters even more if your shop sells vases, balloons, and gifts alongside fresh flowers. Retailers with a heavy giftware mix should confirm the platform shares DNA with' => 'ويزداد هذا أهمية إذا كان محلك يبيع المزهريات والبالونات والهدايا إلى جانب الزهور الطازجة. وعلى المحلات التي تعتمد كثيرًا على الهدايا التأكد من أن المنصة تشترك في أساسها مع',
            'dedicated gift store systems' => 'أنظمة متاجر الهدايا المتخصصة',
            ', so barcoded retail items and made-to-order arrangements ring up through the same screen without workarounds.' => '، حتى تُسجَّل منتجات التجزئة ذات الباركود والتنسيقات المصنوعة حسب الطلب من الشاشة نفسها دون حلول ملتفّة.',
        ],
        'ar/laundry-management' => [
            'Our laundry management software in UAE helps laundry businesses streamline daily operations, reduce manual work, and deliver a better customer experience. From order booking and pickup scheduling to garment tracking and' => 'يساعد برنامج إدارة المغاسل لدينا في الإمارات شركات الغسيل على تبسيط العمليات اليومية وتقليل العمل اليدوي وتقديم تجربة أفضل للعملاء. فمن حجز الطلبات وجدولة الاستلام إلى تتبّع الملابس،',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            ', the platform centralizes every process in one easy-to-use system.' => '، تجمع المنصة كل العمليات في نظام واحد سهل الاستخدام.',
        ],
        'ar/more-pos-industries' => [
            'Gift Store POS' => 'نظام نقاط البيع لمتاجر الهدايا',
            'Book Store POS' => 'نظام نقاط البيع للمكتبات',
            'Chocolate Shop POS' => 'نظام نقاط البيع لمحلات الشوكولاتة',
            'Music Store POS' => 'نظام نقاط البيع لمتاجر الموسيقى',
            'View more' => 'عرض المزيد',
        ],
        'ar/multi-branch-business-pos-uae' => [
            'MultiTech provides advanced multi-branch POS software designed to simplify operations and centralize control for businesses across the UAE.' => 'تقدم MultiTech برنامج نقاط بيع متقدمًا متعدد الفروع، مصممًا لتبسيط العمليات ومركزية التحكم للشركات في أنحاء الإمارات.',
            'Managing various locations' => 'إدارة المواقع المتعددة',
            'in Dubai, Abu Dhabi, Sharjah and beyond becomes easier with one powerful system, from your Dubai head office to your' => 'في دبي وأبوظبي والشارقة وغيرها تصبح أسهل مع نظام واحد قوي، من مكتبك الرئيسي في دبي إلى',
            'Sharjah branches' => 'فروعك في الشارقة',
            'With features like' => 'وبفضل ميزات مثل',
            'automated billing' => 'الفوترة الآلية',
            ', centralized inventory tracking, customer engagement tools and detailed analytics, Our Software ensures each branch runs smoothly while maintaining consistent service quality.' => '، وتتبّع المخزون المركزي، وأدوات التواصل مع العملاء، والتحليلات المفصلة، يضمن برنامجنا أن يعمل كل فرع بسلاسة مع الحفاظ على جودة خدمة ثابتة.',
        ],
        'ar/pos-system-transforms-car-wash-operations-uae' => [
            'Many of our car wash clients also switch to' => 'ينتقل كثير من عملائنا في مغاسل السيارات أيضًا إلى',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            ', sending receipts by SMS or WhatsApp instead of printing them. Customers prefer it, the wash saves on printer rolls, and every invoice remains searchable years later.' => '، فيرسلون الإيصالات عبر الرسائل النصية أو WhatsApp بدلًا من طباعتها. يفضّل العملاء ذلك، وتوفّر المغسلة لفائف الطابعة، وتبقى كل فاتورة قابلة للبحث بعد سنوات.',
        ],
        'ar/restaurant-menu-engineering-uae' => [
            'Digital menus make all of this faster. With QR ordering and' => 'القوائم الرقمية تجعل كل هذا أسرع. فمع الطلب عبر رمز QR،',
            'digital dining menus' => 'قوائم الطعام الرقمية',
            ', you can reorder a section, feature a Puzzle, or change a price without reprinting anything. Delivery listings deserve their own review, since the margin picture there changes once commission is deducted, which we explored in our post on' => '، يمكنك إعادة ترتيب قسم، أو إبراز طبق من فئة «لغز»، أو تغيير سعر دون إعادة طباعة أي شيء. وتستحق قوائم التوصيل مراجعة خاصة بها، لأن صورة الهامش هناك تتغير بعد خصم العمولة، وهو ما تناولناه في مقالنا عن',
            'delivery app integration' => 'التكامل مع تطبيقات التوصيل',
        ],
        'ar/salon-pos-systems-uae-increase-revenue' => [
            'For a deeper look at this topic, check out our guide on' => 'ولنظرة أعمق على هذا الموضوع، اطّلع على دليلنا حول',
            'managing salon appointments' => 'إدارة مواعيد الصالون',
            '. It covers practical techniques that UAE salon owners are already using.' => '. ويتناول أساليب عملية يستخدمها أصحاب الصالونات في الإمارات بالفعل.',
        ],
        'ar/salon-spa-pos-software-uae' => [
            'Weighing up the business case? Read how a' => 'هل تدرس الجدوى التجارية؟ اقرأ كيف',
            'salon POS system helps UAE salons grow revenue' => 'يساعد نظام نقاط البيع للصالونات في زيادة إيرادات الصالونات في الإمارات',
            ', or compare' => '، أو قارن بين',
            'cloud vs traditional POS for salons' => 'نظام نقاط البيع السحابي والتقليدي للصالونات',
            'before you choose. For a side-by-side shortlist, see our' => 'قبل أن تختار. ولقائمة مختصرة تقارن الخيارات جنبًا إلى جنب، اطّلع على',
            'best POS system for salons and spas in the UAE' => 'أفضل نظام نقاط بيع للصالونات والمنتجعات الصحية في الإمارات',
        ],
        'ar/uae-e-invoicing-for-distributors' => [
            'MultiTech already issues FTA-compliant invoices from the van and works offline, syncing when the connection returns. It also offers' => 'تُصدر MultiTech بالفعل فواتير متوافقة مع متطلبات الهيئة الاتحادية للضرائب من الشاحنة، وتعمل دون اتصال وتزامن البيانات عند عودة الاتصال. كما توفر',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            'for digital copies. For your specific ASP setup, ask for a demo to see how MultiTech handles it with your own data.' => 'للحصول على نسخ رقمية. ولإعداد مزود الخدمة المعتمد (ASP) الخاص بك، اطلب عرضًا تجريبيًا لترى كيف تتعامل معه MultiTech باستخدام بياناتك.',
        ],
        'ar/uae-e-invoicing-guide-for-retailers' => [
            'Where this connects to your existing setup is worth understanding. The VAT foundations most UAE businesses already have in place remain the base layer, starting with the particulars every' => 'ومن المفيد أن تفهم موضع ارتباط هذا بإعدادك الحالي. فأسس ضريبة القيمة المضافة الموجودة لدى معظم الشركات في الإمارات تبقى الطبقة الأساسية، بدءًا من البيانات التي',
            'tax invoice must legally show' => 'يجب أن تتضمنها كل فاتورة ضريبية قانونًا',
            'and the wider groundwork in our guide to' => 'والأساس الأوسع في دليلنا حول',
            'VAT-compliant POS software' => 'برامج نقاط البيع المتوافقة مع ضريبة القيمة المضافة',
            '. E-invoicing sits on top of it. MultiTech POS handles tax invoices and credit notes through' => '. وتأتي الفوترة الإلكترونية فوق ذلك. ويتولى MultiTech POS الفواتير الضريبية والإشعارات الدائنة عبر',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            'connected to the same' => 'المرتبطة بنفس',
            'accounting software' => 'برنامج المحاسبة',
            'and' => 'وكذلك',
            'retail POS software' => 'برنامج نقاط البيع للتجزئة',
            'that runs your counter, and for operators running several outlets,' => 'الذي يدير منضدتك. وللمشغلين الذين يديرون عدة منافذ، يحافظ',
            'multi-branch POS' => 'نظام نقاط البيع متعدد الفروع',
            'keeps invoice numbering and records consistent across locations rather than diverging branch by branch.' => 'على اتساق ترقيم الفواتير والسجلات في جميع المواقع بدلًا من أن يختلف من فرع لآخر.',
        ],
        'ar/vat-compliant-pos-software-uae-salons' => [
            'Salons expanding to multiple locations benefit even further. A centralized, VAT-compliant system ensures every branch meets FTA obligations consistently, without retraining staff at each location on a different set of billing rules. Knowing which features to prioritize as you scale is worth understanding early, and it is worth reading our guide on' => 'وتستفيد الصالونات التي تتوسع إلى عدة مواقع أكثر من ذلك. فالنظام المركزي المتوافق مع ضريبة القيمة المضافة يضمن التزام كل فرع بمتطلبات الهيئة الاتحادية للضرائب بشكل متسق، دون إعادة تدريب الموظفين في كل موقع على قواعد فوترة مختلفة. ومن المفيد أن تعرف مبكرًا الميزات التي تستحق الأولوية مع توسعك، لذا ننصحك بقراءة دليلنا حول',
            'key salon POS features 2026' => 'أهم ميزات نظام نقاط البيع للصالونات في 2026',
            'before making any software decision.' => 'قبل اتخاذ أي قرار بشأن البرنامج.',
        ],
        'ar/what-makes-a-tax-invoice-valid' => [
            'MultiTech POS produces compliant tax invoices and credit notes at the counter through' => 'يُصدر MultiTech POS فواتير ضريبية وإشعارات دائنة متوافقة عند المنضدة عبر',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            ', tied to the same' => '، المرتبطة بنفس',
            'accounting software' => 'برنامج المحاسبة',
            'that holds your records, across' => 'الذي يحفظ سجلاتك، في كلٍّ من',
            'retail POS software' => 'برنامج نقاط البيع للتجزئة',
            'and' => 'وكذلك',
            'restaurant POS' => 'نظام نقاط البيع للمطاعم',
            'alike. The broader VAT groundwork is covered in our guide to' => 'على حد سواء. ونتناول الأساس الأوسع لضريبة القيمة المضافة في دليلنا حول',
            'VAT-compliant POS software' => 'برامج نقاط البيع المتوافقة مع ضريبة القيمة المضافة',
        ],
        'ar/why-your-daily-totals-do-not-match' => [
            'MultiTech POS records online and in-store sales in one ledger inside the same' => 'يسجّل MultiTech POS المبيعات عبر الإنترنت وفي المتجر في دفتر واحد داخل نفس',
            'retail POS software' => 'برنامج نقاط البيع للتجزئة',
            'that runs your counter, connected through the' => 'الذي يدير منضدتك، ومتصلًا عبر',
            'WooCommerce POS integration' => 'تكامل نظام نقاط البيع مع WooCommerce',
            ', with' => '، مع',
            'paperless invoicing' => 'الفوترة الإلكترونية',
            'applying the same standard to both channels.' => 'التي تطبق المعيار نفسه على القناتين.',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('page_sections')) {
            return;
        }
        $done = [];
        foreach (self::TEXTS as $slug => $texts) {
            if ($page = Page::query()->where('slug', $slug)->first()) {
                foreach (PageSection::query()->where('page_id', $page->id)->get() as $section) {
                    $changed = false;
                    if ($section->type === 'html') {
                        $html = $this->translate((string) $section->content, $texts);
                        if ($html !== $section->content) {
                            Activity::revision($section, 'English text left on the Arabic page');
                            $section->content = $html;
                            $changed = true;
                        }
                    } elseif (is_array($section->attrs)) {
                        $attrs = $section->attrs;
                        array_walk_recursive($attrs, function (&$value) use ($texts) {
                            if (is_string($value)) {
                                $value = $this->translateString($value, $texts);
                            }
                        });
                        if ($attrs !== $section->attrs) {
                            Activity::revision($section, 'English text left on the Arabic page');
                            $section->attrs = $attrs;
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        $section->save();
                        $done[] = '/'.$slug.'/ #'.$section->id;
                    }
                }
            } elseif ($post = Post::query()->where('slug', $slug)->first()) {
                $html = $this->translate((string) $post->content, $texts);
                if ($html !== $post->content) {
                    Activity::revision($post, 'English text left on the Arabic post');
                    $post->content = $html;
                    $post->save();
                    $done[] = '/'.$slug.'/ (post)';
                }
            }
        }
        if ($done) {
            \App\Cms\Cms::flush();
            Activity::log('update', null, null, ['translated' => $done], 'Arabic pages: English text left over translated (migration)');
            Log::info('Arabic leftover English (live): '.implode(' | ', $done));
        }
    }

    /** Each English text where it is a whole text node (between two tags), longest first. */
    public function translate(string $html, array $texts): string
    {
        uksort($texts, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($texts as $english => $arabic) {
            $html = preg_replace_callback('/(>(?:\s|&nbsp;)*)'.$this->words($english).'((?:\s|&nbsp;)*<)/u',
                fn ($m) => $m[1].$arabic.$m[2], $html);
        }

        return $html;
    }

    /** A component option that is exactly one of the texts. */
    public function translateString(string $value, array $texts): string
    {
        foreach ($texts as $english => $arabic) {
            if (preg_match('/^\s*'.$this->words($english).'\s*$/u', $value)) {
                return $arabic;
            }
        }

        return $value;
    }

    /** Regex for the text: any spacing between words, & and ’ also as entities. */
    private function words(string $text): string
    {
        $parts = preg_split('/\s+/', trim($text));

        return implode('(?:\s|&nbsp;)+', array_map(function ($word) {
            $word = preg_quote($word, '/');
            $word = str_replace('&', '(?:&amp;|&#038;|&)', $word);

            return preg_replace('/[’\']/u', '(?:’|\'|&rsquo;|&#8217;|&#039;|&#39;)', $word);
        }, $parts));
    }

    public function down(): void
    {
        // content: undo through list_section_revisions / restore_section_revision
    }
};
