@php
    // Absolute URLs for canonical / social tags
    $siteUrl = request()->getSchemeAndHttpHost();
    $pageUrl = $siteUrl.$base.$current;
    // inline @section values arrive already escaped; decode so {{ }} escapes them only once
    $section = fn ($name, $default = '') => trim(html_entity_decode($__env->yieldContent($name, $default), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $pageTitle = $section('title', config('site.name'));
    $pageDescription = $section('description');
    // SEO overrides saved through the MCP (empty = the defaults below)
    $canonical = $section('canonical') ?: $pageUrl;
    if (str_starts_with($canonical, '/')) {
        $canonical = $siteUrl.$base.$canonical;
    }
    $ogTitle = $section('og_title') ?: $pageTitle;
    $ogDescription = $section('og_description') ?: $pageDescription;
    $twitterCard = $section('twitter_card') ?: 'summary_large_image';
    // SITE_NOINDEX (pre-launch) wins over every page's own robots value
    $robots = \App\Cms\Cms::noindex() ? 'noindex, nofollow' : $section('robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1');
    // Language: this page in the other language (hreflang + switcher), only when it is published
    $locale = \App\Cms\Locale::current();
    $localeInfo = \App\Cms\Locale::SUPPORTED[$locale];
    $alternates = ($errorPage ?? false) ? [] : \App\Cms\Locale::alternates($current);
    // not on pages that are noindex by their own setting (thank-you); SITE_NOINDEX alone does not matter
    $hreflang = count($alternates) > 1 && ! str_contains(strtolower($section('robots')), 'noindex') ? $alternates : [];
    $other = $locale === 'ar' ? 'en' : 'ar';
    $langSwitch = isset($alternates[$other]) ? [
        'url' => $siteUrl.$base.$alternates[$other],
        'label' => \App\Cms\Locale::SUPPORTED[$other]['native'],
        'hreflang' => $other,
    ] : null;
    $ogImage = $section('og_image') ?: $base.config('site.logo');
    if (str_starts_with($ogImage, '/')) {
        $ogImage = $siteUrl.$ogImage;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $localeInfo['hreflang'] }}" dir="{{ $localeInfo['dir'] }}"@if ($locale === 'ar') translate="no"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($locale === 'ar')
        {{-- the Arabic page is the translation: stop Chrome / Google Translate turning it back into English --}}
        <meta name="google" content="notranslate">
    @endif
    <title>{{ $pageTitle }}</title>
    @if ($pageDescription)
        <meta name="description" content="{{ $pageDescription }}">
    @endif
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($hreflang as $lang => $path)
    <link rel="alternate" hreflang="{{ \App\Cms\Locale::SUPPORTED[$lang]['hreflang'] }}" href="{{ $siteUrl.$base.$path }}">
    @endforeach
    @if (isset($hreflang['en']))
    <link rel="alternate" hreflang="x-default" href="{{ $siteUrl.$base.$hreflang['en'] }}">
    @endif
    @if (config('site.google_site_verification'))
        <meta name="google-site-verification" content="{{ config('site.google_site_verification') }}">
    @endif

    <meta property="og:locale" content="{{ $localeInfo['og'] }}">
    @foreach ($hreflang as $lang => $path)
        @if ($lang !== $locale)
    <meta property="og:locale:alternate" content="{{ \App\Cms\Locale::SUPPORTED[$lang]['og'] }}">
        @endif
    @endforeach
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ config('site.name') }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    @if ($ogDescription)
        <meta property="og:description" content="{{ $ogDescription }}">
    @endif
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="{{ $twitterCard }}">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    @if ($ogDescription)
        <meta name="twitter:description" content="{{ $ogDescription }}">
    @endif
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="icon" href="{{ $base }}/images/2025/12/logo4-150x80.png" sizes="32x32">
    <link rel="icon" href="{{ $base }}/images/2025/12/logo4.png" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ $base }}/images/2025/12/logo4.png">

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    @if ($locale === 'ar')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ $base }}/css/style.rtl.min.css?v=39">
    <link rel="stylesheet" href="{{ $base }}/css/ar.min.css?v=2">
    @else
    <link rel="stylesheet" href="{{ $base }}/css/style.min.css?v=39">
    @endif

    @include('partials.schema-site', ['siteUrl' => $siteUrl.$base])
    @stack('schema')
    @include('partials.analytics')
    @stack('head')
</head>
<body class="@yield('body_class')">
    @if (config('site.gtm_id'))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ config('site.gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif

    @include('partials.header')

    <main id="content">
        @yield('content')
    </main>

    {{-- Interactive sections (calculator, quiz, builder ...) picked for this page.
         Pages set @section('page_kind'); @section('no_cro') leaves them out. --}}
    @unless ($__env->hasSection('no_cro'))
        @include('partials.cro.zone', ['kind' => $section('page_kind') ?: 'general', 'slug' => trim($current, '/') ?: 'home', 'dayOnPage' => $__env->hasSection('day_on_page')])
        @include('partials.callback')
    @endunless

    @include('partials.footer')
    @include('partials.whatsapp')
    @include('partials.mobile-cta')
    <template id="inline-cta">@include('partials.inline-cta')</template>

    <script src="{{ $base }}/js/main.min.js?v=16" defer></script>
    @stack('scripts')
    @include('partials.lead-tracking')
</body>
</html>
