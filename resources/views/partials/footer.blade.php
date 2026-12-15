<footer class="site-footer">
    <div class="wrap footer-main">
        <div class="footer-brand">
            <a href="{{ $lbase }}/" class="footer-logo">
                <img src="{{ $base }}/images/2025/12/multitechpos-logo-e1781947344295.png" alt="MultiTech POS" width="170" height="79">
            </a>
            <p>{{ __('Smart, VAT-compliant POS and ERP solutions for retail, restaurants, salons, pharmacies and growing businesses across the UAE.') }}</p>
            <ul class="footer-badges">
                <li><i class="fas fa-check-circle"></i> {{ __('UAE VAT & FTA compliant') }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __(':years years experience', ['years' => setting('stat_years')]) }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __(':support local support', ['support' => setting('stat_support')]) }}</li>
            </ul>
            <div class="footer-social">
                @foreach (\App\Cms\Content::socialLinks() as $social)
                {{-- LinkedIn answers every crawler with error 999, which audits count as a broken link on each page:
                     main.js turns data-href into the href. The profile is still in the schema (sameAs). --}}
                <a {!! str_contains($social['url'], 'linkedin.com') ? 'data-href' : 'href' !!}="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"><i class="{{ $social['icon'] }}"></i></a>
                @endforeach
                <a href="{{ config('site.whatsapp') }}" target="_blank" rel="noopener" aria-label="{{ __('WhatsApp') }}"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="footer-col">
            <p class="footer-title">{{ __('POS Software') }}</p>
            <ul class="footer-links">
                @if($menuUrl = \App\Cms\Locale::pageLink('retail-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Retail POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('food-restaurant-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Restaurant POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('salon-spa-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Salon & Spa POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('service-business-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Service Business POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('custom-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Custom POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('business-erps'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Business ERPs') }}</a></li>@endif
            </ul>
        </div>

        <div class="footer-col">
            <p class="footer-title">{{ __('Industries') }}</p>
            <ul class="footer-links">
                @if($menuUrl = \App\Cms\Locale::pageLink('grocery-pos-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Grocery & Supermarket') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('pharmacy-pos-system-in-the-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Pharmacy POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('jewelry-pos-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Jewelry POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('perfume-shop-pos-software-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Perfume Shop POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('bakery-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Bakery POS') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('van-sales-management-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Van Sales') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('more-pos-industries'))<li><a href="{{ $base }}{{ $menuUrl }}" class="footer-more">{{ __('All industries') }} <i class="fas fa-arrow-right"></i></a></li>@endif
            </ul>
        </div>

        <div class="footer-col">
            <p class="footer-title">{{ __('Company') }}</p>
            <ul class="footer-links">
                @if($menuUrl = \App\Cms\Locale::pageLink('about-us'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('About Us') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('features'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('POS Features') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('downloads'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Downloads') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('our-blogs'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Blog') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('frequently-asked-questions-multitech-pos'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('FAQ') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('contact'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Contact') }}</a></li>@endif
            </ul>
        </div>

        <div class="footer-col footer-contact">
            <p class="footer-title">{{ __('Get in Touch') }}</p>
            <ul class="footer-links">
                <li><i class="fas fa-map-marker-alt"></i><span>{{ __(setting('address') ?? '') }}</span></li>
                <li><i class="fas fa-phone-alt"></i><a href="tel:{{ config('site.phone') }}">{{ config('site.phone_display') }}</a></li>
                <li><i class="far fa-envelope"></i><a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a></li>
                <li><i class="far fa-clock"></i><span>{!! __('Sat – Thu: 9:00 AM – 6:00 PM<br>Friday: Closed') !!}</span></li>
            </ul>
            <a href="{{ $lbase }}/contact/" class="btn btn--primary footer-cta">{{ __('Book a Free Demo') }}</a>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="wrap footer-bottom__inner">
            <p>{!! __('&copy; :year MultiTech POS. All rights reserved by <a href="https://mait.ae/" target="_blank" rel="noopener">MAIT</a>.', ['year' => date('Y')]) !!}</p>
            <ul class="footer-legal">
                @if($menuUrl = \App\Cms\Locale::pageLink('privacy-policy'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Privacy Policy') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('terms-of-service'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Terms & Conditions') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('support-policy'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Support Policy') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('security-policy'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Security Policy') }}</a></li>@endif
                @if($menuUrl = \App\Cms\Locale::pageLink('cookie-policy'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Cookie Policy') }}</a></li>@endif
            </ul>
        </div>
    </div>
</footer>
