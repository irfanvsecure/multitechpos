@php($langSwitch = $langSwitch ?? null)
{{-- Top bar (scrolls away) --}}
<div class="topbar">
    <div class="wrap topbar__inner">
        <p class="topbar__note"><i class="fas fa-shield-alt"></i> {{ __('UAE VAT & FTA compliant POS & ERP solutions') }}</p>
        <ul class="topbar__links">
            <li><a href="tel:{{ config('site.phone') }}"><i class="fas fa-phone-alt"></i> {{ config('site.phone_display') }}</a></li>
            <li><a href="mailto:{{ config('site.email') }}"><i class="far fa-envelope"></i> {{ config('site.email') }}</a></li>
            <li><a href="{{ config('site.whatsapp') }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> {{ __('WhatsApp') }}</a></li>
            @if ($langSwitch)
            <li class="topbar__lang"><a href="{{ $langSwitch['url'] }}" hreflang="{{ $langSwitch['hreflang'] }}" lang="{{ $langSwitch['hreflang'] }}"><i class="fas fa-globe"></i> {{ $langSwitch['label'] }}</a></li>
            @endif
        </ul>
    </div>
</div>

{{-- Main header (sticky) --}}
<header class="site-header" data-header>
    <div class="header-main">
        <div class="wrap header-main__inner">
            <a href="{{ $lbase }}/" class="header-logo" aria-label="{{ __('MultiTech POS home') }}">
                <img src="{{ $base }}/images/2025/12/logo4.png" alt="MultiTech POS" width="122" height="50">
            </a>

            <nav class="main-nav" id="main-nav" aria-label="{{ __('Main menu') }}">
                <div class="main-nav__head">
                    <img src="{{ $base }}/images/2025/12/logo4.png" alt="MultiTech POS" width="100" height="41">
                    <button class="nav-close" type="button" aria-label="{{ __('Close menu') }}"><i class="fas fa-times"></i></button>
                </div>

                <ul class="menu">
                    <li class="menu__home"><a href="{{ $lbase }}/" class="menu__link">{{ __('Home') }}</a></li>
                    @if($menuUrl = \App\Cms\Locale::pageLink('about-us'))<li><a href="{{ $base }}{{ $menuUrl }}" class="menu__link">{{ __('About Us') }}</a></li>@endif

                    {{-- POS Software --}}
                    <li class="has-mega">
                        <a href="{{ $lbase }}/pos-software-uae/" class="menu__link">{{ __('POS Software') }}</a>
                        <button class="submenu-toggle" type="button" aria-label="{{ __('Show POS Software menu') }}"><i class="fas fa-chevron-down"></i></button>
                        <div class="mega">
                            <div class="wrap mega__inner">
                                <div class="mega__col">
                                    <p class="mega__title"><a href="{{ $lbase }}/by-industry/">{{ __('By Industry') }}</a></p>
                                    <ul class="mega__list">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('retail-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-shopping-cart"></i><span>{{ __('Retail POS') }}<small>{{ __('Shops, boutiques & chains') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('salon-spa-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-spa"></i><span>{{ __('Salon & Spa POS') }}<small>{{ __('Bookings, staff & packages') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('food-restaurant-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-utensils"></i><span>{{ __('Food & Restaurant POS') }}<small>{{ __('Tables, KOT & delivery') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('service-business-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-concierge-bell"></i><span>{{ __('Service Business POS') }}<small>{{ __('Jobs, invoices & customers') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('custom-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-sliders-h"></i><span>{{ __('Custom POS') }}<small>{{ __('Built around your workflow') }}</small></span></a></li>@endif
                                    </ul>
                                </div>
                                <div class="mega__col">
                                    <p class="mega__title"><a href="{{ $lbase }}/business-size/">{{ __('By Business Size') }}</a></p>
                                    <ul class="mega__list">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('small-business-pos-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-store"></i><span>{{ __('Small Business POS') }}<small>{{ __('Start simple, grow later') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('multi-branch-business-pos-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-network-wired"></i><span>{{ __('Multi Branch POS') }}<small>{{ __('All branches, one dashboard') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('enterprise-pos-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-building"></i><span>{{ __('Enterprise POS') }}<small>{{ __('Scale, control & reporting') }}</small></span></a></li>@endif
                                    </ul>
                                </div>
                                @include('partials.mega-promo')
                            </div>
                        </div>
                    </li>

                    {{-- POS Features --}}
                    <li class="has-mega">
                        <a href="{{ $lbase }}/features/" class="menu__link">{{ __('POS Features') }}</a>
                        <button class="submenu-toggle" type="button" aria-label="{{ __('Show POS Features menu') }}"><i class="fas fa-chevron-down"></i></button>
                        <div class="mega">
                            <div class="wrap mega__inner">
                                <div class="mega__col mega__col--wide">
                                    <p class="mega__title"><a href="{{ $lbase }}/features/">{{ __('POS Features') }}</a></p>
                                    <ul class="mega__list mega__list--2">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('multi-location-integration'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-map-marked-alt"></i><span>{{ __('Multi Location Integration') }}<small>{{ __('Stock & sales across branches') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('customers'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-users"></i><span>{{ __('Customers Management') }}<small>{{ __('Profiles, loyalty & history') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('appointment-booking-pos-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="far fa-calendar-check"></i><span>{{ __('Appointment Booking') }}<small>{{ __('Fewer no-shows, full calendar') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('table-management-pos-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-chair"></i><span>{{ __('Table Management') }}<small>{{ __('Floor plans & split bills') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('mobile-multitechpos'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-mobile-alt"></i><span>{{ __('Mobile App POS') }}<small>{{ __('Sell & report on the go') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('woocommerce-pos'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fab fa-wordpress"></i><span>{{ __('WooCommerce POS') }}<small>{{ __('Online & store in sync') }}</small></span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('e-invoicing-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-file-invoice"></i><span>{{ __('E-Invoicing') }}<small>{{ __('Digital, VAT-ready receipts') }}</small></span></a></li>@endif
                                    </ul>
                                </div>
                                @include('partials.mega-promo')
                            </div>
                        </div>
                    </li>

                    {{-- Business ERPs --}}
                    <li class="has-mega">
                        <a href="{{ $lbase }}/business-erps/" class="menu__link">{{ __('Business ERPs') }}</a>
                        <button class="submenu-toggle" type="button" aria-label="{{ __('Show Business ERPs menu') }}"><i class="fas fa-chevron-down"></i></button>
                        <div class="mega">
                            <div class="wrap mega__inner">
                                <div class="mega__col">
                                    <p class="mega__title">{{ __('Operations') }}</p>
                                    <ul class="mega__list">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('stock-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-boxes"></i><span>{{ __('Stock Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('retail-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-tags"></i><span>{{ __('Retail Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('restaurant-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-hamburger"></i><span>{{ __('Restaurant Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('distribution-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-truck"></i><span>{{ __('Distribution Management') }}</span></a></li>@endif
                                    </ul>
                                </div>
                                <div class="mega__col">
                                    <p class="mega__title">{{ __('Industry Systems') }}</p>
                                    <ul class="mega__list">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('salon-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-cut"></i><span>{{ __('Salon Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('tailor-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-tshirt"></i><span>{{ __('Tailor Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('laundry-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-soap"></i><span>{{ __('Laundry Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('hospital-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-hospital"></i><span>{{ __('Hospital Management') }}</span></a></li>@endif
                                    </ul>
                                </div>
                                <div class="mega__col">
                                    <p class="mega__title">{{ __('People & Finance') }}</p>
                                    <ul class="mega__list">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('employee-management'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-user-tie"></i><span>{{ __('Employee Management') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('payroll-software'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-money-check-alt"></i><span>{{ __('Payroll Software') }}</span></a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('accounting-software'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-calculator"></i><span>{{ __('Accounting Software') }}</span></a></li>@endif
                                    </ul>
                                    <a href="{{ $lbase }}/business-erps/" class="mega__all">{{ __('View all ERPs') }} <i class="fas fa-arrow-right"></i></a>
                                </div>
                                @include('partials.mega-promo')
                            </div>
                        </div>
                    </li>

                    {{-- Downloads --}}
                    <li class="has-sub">
                        <a href="{{ $lbase }}/downloads/" class="menu__link">{{ __('Downloads') }}</a>
                        <button class="submenu-toggle" type="button" aria-label="{{ __('Show Downloads menu') }}"><i class="fas fa-chevron-down"></i></button>
                        <ul class="dropdown">
                            @if($menuUrl = \App\Cms\Locale::pageLink('restropro'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-download"></i> RestroPro</a></li>@endif
                            @if($menuUrl = \App\Cms\Locale::pageLink('salonpro'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-download"></i> SalonPro</a></li>@endif
                            @if($menuUrl = \App\Cms\Locale::pageLink('laundrypro'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-download"></i> LaundryPro</a></li>@endif
                            @if($menuUrl = \App\Cms\Locale::pageLink('tailorpro'))<li><a href="{{ $base }}{{ $menuUrl }}"><i class="fas fa-download"></i> TailorPro</a></li>@endif
                        </ul>
                    </li>

                    {{-- Industries --}}
                    <li class="has-mega">
                        <a href="{{ $lbase }}/more-pos-industries/" class="menu__link">{{ __('Industries') }}</a>
                        <button class="submenu-toggle" type="button" aria-label="{{ __('Show Industries menu') }}"><i class="fas fa-chevron-down"></i></button>
                        <div class="mega">
                            <div class="wrap mega__inner mega__inner--industries">
                                <div class="mega__col">
                                    <p class="mega__title"><i class="fas fa-shopping-bag"></i> {{ __('Retail Stores') }}</p>
                                    <ul class="mega__links">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('fashion-pos-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Fashion POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('jewelry-pos-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Jewelry POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('gold-shop-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Gold Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('perfume-shop-pos-software-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Perfume Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('gift-store-pos-system-in-the-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Gift Store POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('flower-shop-pos-system-in-the-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Flower Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('book-store-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Book Store POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('furniture-store-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Furniture Store POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('toy-shop-pos-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Toy Shop POS') }}</a></li>@endif
                                    </ul>
                                </div>
                                <div class="mega__col">
                                    <p class="mega__title"><i class="fas fa-mug-hot"></i> {{ __('Food & Hospitality') }}</p>
                                    <ul class="mega__links">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('bakery-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Bakery POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('fast-food-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Fast Food POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('food-truck-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Food Truck POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('coffee-shop-pos-system-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Coffee Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('chocolate-shop-pos-system-in-the-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Chocolate Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('dates-shop-pos-system-in-the-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Dates Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('hotel-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Hotel POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('delivery-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Delivery POS') }}</a></li>@endif
                                    </ul>
                                </div>
                                <div class="mega__col">
                                    <p class="mega__title"><i class="fas fa-heartbeat"></i> {{ __('Beauty & Health') }}</p>
                                    <ul class="mega__links">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('nail-salon-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Nail Salon POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('barber-shop-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Barber Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('spa-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Spa POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('medical-spa-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Medical Spa POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('beauty-clinic-pos-software-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Beauty Clinic POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('pharmacy-pos-system-in-the-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Pharmacy POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('gym-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Gym POS') }}</a></li>@endif
                                    </ul>
                                </div>
                                <div class="mega__col">
                                    <p class="mega__title"><i class="fas fa-tools"></i> {{ __('Services & Specialty') }}</p>
                                    <ul class="mega__links">
                                        @if($menuUrl = \App\Cms\Locale::pageLink('grocery-pos-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Grocery POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('van-sales-management-system-in-uae'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Van Sales') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('car-wash-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Car Wash POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('gas-station-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Gas Station POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('golf-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Golf POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('bike-shop-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Bike Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('gaming-store-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Gaming Store POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('music-store-pos-point-of-sale-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Music Store POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('pet-shop-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Pet Shop POS') }}</a></li>@endif
                                        @if($menuUrl = \App\Cms\Locale::pageLink('hemp-pos-software'))<li><a href="{{ $base }}{{ $menuUrl }}">{{ __('Hemp POS') }}</a></li>@endif
                                    </ul>
                                </div>
                            </div>
                            <div class="mega__foot">
                                <div class="wrap mega__foot-inner">
                                    <span>{!! __("Can't find your business type? We build POS for every industry in the UAE.") !!}</span>
                                    <a href="{{ $lbase }}/more-pos-industries/" class="mega__all">{{ __('View all industries') }} <i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </li>

                    @if($menuUrl = \App\Cms\Locale::pageLink('contact'))<li><a href="{{ $base }}{{ $menuUrl }}" class="menu__link">{{ __('Contact') }}</a></li>@endif
                </ul>

                <div class="main-nav__cta">
                    <a href="{{ $lbase }}/contact/" class="btn btn--primary btn--block">{{ __('Book a Free Demo') }}</a>
                    <a href="{{ config('site.whatsapp') }}" class="btn btn--whatsapp btn--block" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> {{ __('Chat on WhatsApp') }}</a>
                    @if ($langSwitch)
                    <a href="{{ $langSwitch['url'] }}" class="btn btn--outline btn--block" hreflang="{{ $langSwitch['hreflang'] }}" lang="{{ $langSwitch['hreflang'] }}"><i class="fas fa-globe"></i> {{ $langSwitch['label'] }}</a>
                    @endif
                </div>
            </nav>

            <div class="header-actions">
                <a href="tel:{{ config('site.phone') }}" class="header-call">
                    <span class="header-call__icon"><i class="fas fa-phone-alt"></i></span>
                    <span class="header-call__text"><small>{{ __('Call our experts') }}</small>{{ config('site.phone_display') }}</span>
                </a>
                @if ($langSwitch)
                <a href="{{ $langSwitch['url'] }}" class="header-lang" hreflang="{{ $langSwitch['hreflang'] }}" lang="{{ $langSwitch['hreflang'] }}" aria-label="{{ $langSwitch['hreflang'] === 'ar' ? 'اقرأ هذه الصفحة بالعربية' : 'Read this page in English' }}">{{ $langSwitch['hreflang'] === 'ar' ? 'ع' : 'EN' }}</a>
                @endif
                <a href="{{ $lbase }}/contact/" class="btn btn--primary header-btn">{{ __('Book Free Demo') }}</a>
                <button class="nav-toggle" type="button" aria-label="{{ __('Open menu') }}" aria-controls="main-nav" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </div>
    <div class="nav-backdrop" data-nav-close></div>
</header>
