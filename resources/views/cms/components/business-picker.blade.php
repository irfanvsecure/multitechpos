{{-- Home "What kind of business do you run?" picker. Businesses: form_options "business_types". --}}
@php
    $businesses = \App\Cms\FormOptions::list('business_types');
    // option urls are English site paths: Arabic pages link to the Arabic page
    $pageUrl = fn ($url) => \App\Cms\Locale::isArabic() && str_starts_with((string) $url, '/') ? \App\Cms\Locale::path($url) : $url;
@endphp
<section class="home-section">
    <div class="wrap">
        <div class="home-head" data-reveal>
            <span class="tag">{{ $tag }}</span>
            <h2>{!! $heading !!}</h2>
            <p>{{ $text }}</p>
        </div>

        <div class="biz-picker" data-biz-picker data-reveal>
            <div class="biz-picker__tabs" role="tablist" aria-label="{{ __('Business type') }}">
                @foreach ($businesses as $i => $business)
                    <button type="button" class="biz-picker__tab" role="tab" id="biz-tab-{{ $i }}" aria-controls="biz-panel-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}">
                        <span class="icon-tile icon-tile--{{ $business['tile'] }}"><i class="{{ $business['icon'] }}"></i></span>
                        {{ __($business['label']) }}
                    </button>
                @endforeach
            </div>

            @foreach ($businesses as $i => $business)
                <div class="biz-picker__panel" role="tabpanel" id="biz-panel-{{ $i }}" aria-labelledby="biz-tab-{{ $i }}" @if ($i > 0) hidden @endif>
                    <div class="biz-picker__info">
                        <h3>{{ __('POS for :business', ['business' => $business['label'] === 'Something else' ? __('every other business') : __($business['label'])]) }}</h3>
                        <p>{{ __($business['text'] ?? '') }}</p>
                        <ul class="check-list">
                            @foreach ($business['points'] ?? [] as $point)
                                <li><i class="fas fa-check-circle"></i> {{ __($point) }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="biz-picker__actions">
                        <a href="#hero-demo" class="btn btn--primary" data-focus-form data-business="{{ $business['name'] }}">{{ __('Get a demo for my business') }} <i class="fas fa-arrow-right"></i></a>
                        <a href="{{ $base }}{{ $pageUrl($business['url'] ?? '/') }}" class="link-arrow">{{ __('See all features') }} <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
