{{-- Problem finder: tick problems, see the MultiTech fix for each one --}}
@php
    // the links are English site paths: Arabic pages link to the Arabic page
    $pageUrl = fn ($url) => \App\Cms\Locale::isArabic() && str_starts_with((string) $url, '/') ? \App\Cms\Locale::path($url) : $url;
@endphp
<section class="cro cro-finder" data-cro="finder" data-wa="{{ $wa }}">
    <div class="wrap">
        <div class="home-head" data-reveal>
            <span class="tag"><i class="fas fa-search"></i> {{ __('Problem Finder') }}</span>
            <h2>{!! __('What’s Slowing Your <span class="text-gradient">Business</span> Down?') !!}</h2>
            <p>{{ __('Tick everything that sounds familiar. We show you the MultiTech fix for each one, straight away.') }}</p>
        </div>

        <div class="cro-finder__board" data-reveal>
            <div class="cro-finder__cols">
                @foreach ($cro['problems'] as [$group, $icon, $items])
                    <fieldset class="cro-finder__col">
                        <legend><i class="{{ $icon }}"></i> {{ __($group) }}</legend>
                        @foreach ($items as [$problem, $fix, $link])
                            <label class="cro-finder__item">
                                <input type="checkbox" data-fix="{{ __($fix) }}" data-link="{{ $base }}{{ $pageUrl($link) }}" data-label="{{ __($problem) }}" value="{{ $problem }}">
                                <span class="cro-finder__box"><i class="fas fa-check"></i></span>
                                <span>{{ __($problem) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>

            <div class="cro-finder__result" aria-live="polite">
                <p class="cro-finder__empty"><i class="far fa-hand-point-up"></i> {{ __('Tick a problem above to see how MultiTech fixes it.') }}</p>
                <div class="cro-finder__found" hidden>
                    <p class="cro-finder__count">{!! __(':count fixes for your business', ['count' => '<strong data-count-out>0</strong>']) !!}</p>
                    <ul class="cro-finder__fixes"></ul>
                    <div class="cro-finder__actions">
                        <a href="{{ $lbase }}/contact/" class="btn btn--primary" data-focus-form>{{ __('Show me these in a demo') }} <i class="fas fa-arrow-right"></i></a>
                        <a href="{{ config('site.whatsapp') }}" class="btn btn--light" target="_blank" rel="noopener" data-wa-out><i class="fab fa-whatsapp"></i> {{ __('Send my list') }}</a>
                        <button type="button" class="cro-link" data-clear>{{ __('Clear all') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
