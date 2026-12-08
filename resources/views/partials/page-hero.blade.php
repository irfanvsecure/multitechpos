{{--
    Page banner used by the inner pages.
    $title  - page heading (h1)
    $image  - background image path (optional)
    $parent - ['name' => ..., 'url' => ...] for the breadcrumb (optional)
    $text   - short intro under the heading (optional, defaults to the page's meta description)
    $actions - false hides the demo / WhatsApp buttons and the demo form (optional)
--}}
@include('partials.schema-breadcrumb', ['items' => array_values(array_filter([
    ['name' => __('Home'), 'url' => '/'],
    isset($parent) ? ['name' => __($parent['name'] ?? ''), 'url' => $parent['url'] ?? '/'] : null,
    ['name' => $title, 'url' => $current],
]))])
@php
    $withForm = $actions ?? true;
    // inline @section values arrive escaped; decode so {{ }} escapes them only once
    $text ??= trim(html_entity_decode($__env->yieldContent('description'), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: null;
    // site paths from the attrs are English ("/by-industry/"): Arabic pages link to the Arabic page
    $parentUrl = isset($parent['url']) && \App\Cms\Locale::isArabic() && str_starts_with($parent['url'], '/') ? \App\Cms\Locale::path($parent['url']) : ($parent['url'] ?? '');
@endphp
@section('page_kind', 'landing')
<section class="page-hero{{ $withForm ? ' page-hero--form' : '' }}" @isset($image) style="background-image:url('{{ $base }}{{ $image }}')" @endisset>
    <div class="hero-blobs" aria-hidden="true">
        <span class="hero-blob hero-blob--blue"></span>
        <span class="hero-blob hero-blob--violet"></span>
        <span class="hero-blob hero-blob--teal"></span>
        <span class="hero-grid"></span>
    </div>

    <div class="wrap page-hero__grid">
        <div class="page-hero__inner">
            <nav class="breadcrumb" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ $lbase }}/">{{ __('Home') }}</a>
                @isset($parent)
                    <i class="fas fa-chevron-right"></i>
                    <a href="{{ $base }}{{ $parentUrl }}">{{ __($parent['name']) }}</a>
                @endisset
                <i class="fas fa-chevron-right"></i>
                <span>{!! strip_tags($title) !!}</span>
            </nav>
            <h1>{!! $title !!}</h1>
            @isset($text)
                <p class="page-hero__text">{{ $text }}</p>
            @endisset
            @if ($withForm)
                <div class="page-hero__actions">
                    <a href="{{ $lbase }}/contact/" class="btn btn--primary btn--lg-pad">{{ __('Book a Free Demo') }} <i class="fas fa-arrow-right"></i></a>
                    <a href="tel:{{ config('site.phone') }}" class="btn btn--ghost btn--lg-pad btn--call" title="{{ config('site.phone_display') }}"><i class="fas fa-phone-alt"></i> {{ __('Call Now') }}</a>
                    <a href="{{ config('site.whatsapp') }}" class="btn btn--ghost btn--lg-pad" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> {{ __('Chat on WhatsApp') }}</a>
                </div>
            @endif
            <ul class="page-hero__trust">
                <li><i class="fas fa-check-circle"></i> {{ __(':count UAE businesses', ['count' => setting('stat_businesses')]) }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __('VAT & FTA compliant') }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __(':support local support', ['support' => setting('stat_support')]) }}</li>
            </ul>
        </div>

        @if ($withForm)
            @include('partials.quick-form', ['source' => strip_tags($title)])
        @endif
    </div>
</section>
