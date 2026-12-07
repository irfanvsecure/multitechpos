{{-- Loss calculator: sliders with the visitor's own numbers, result in AED per year --}}
@php
    $calc = $ind['calculator'];
    // Arabic: "200,000 درهم" (currency after the number) instead of "AED 200,000"
    $money = fn ($s) => ($s['prefix'] ?? '') === 'AED ' && \App\Cms\Locale::isArabic();
@endphp
<section class="cro cro-calc" data-cro="calculator" data-formula="{{ $calc['formula'] }}" data-wa="{{ $wa }}">
    <div class="wrap cro-calc__grid">
        <div class="cro-calc__inputs" data-reveal>
            <span class="tag"><i class="fas fa-calculator"></i> {{ __($calc['tag']) }}</span>
            <h2>{{ __($calc['title']) }}</h2>
            <p>{{ __($calc['intro']) }}</p>

            @foreach ($calc['sliders'] as $i => $s)
                <label class="cro-slider">
                    <span class="cro-slider__top">
                        <span>{{ __($s['label']) }}</span>
                        <output data-prefix="{{ $money($s) ? '' : ($s['prefix'] ?? '') }}" data-suffix="{{ $money($s) ? ' '.__('AED') : ($s['suffix'] ?? '') }}"></output>
                    </span>
                    <input type="range" min="{{ $s['min'] }}" max="{{ $s['max'] }}" step="{{ $s['step'] }}" value="{{ $s['value'] }}" data-label="{{ $s['label'] }}" data-label-local="{{ __($s['label']) }}">
                </label>
            @endforeach
        </div>

        <div class="cro-calc__result" data-reveal>
            <p class="cro-calc__label">{{ __($calc['result']) }}</p>
            <p class="cro-calc__big">{!! __('AED :amount', ['amount' => '<span data-total>0</span>']) !!}</p>
            <p class="cro-calc__month">{!! __('That is about <strong>AED :amount</strong> a month.', ['amount' => '<span data-month>0</span>']) !!}</p>
            <p class="cro-calc__fix"><i class="fas fa-lightbulb"></i> {{ __($calc['fix']) }}</p>
            <a href="{{ config('site.whatsapp') }}" class="btn btn--primary btn--block" target="_blank" rel="noopener" data-wa-out><i class="fab fa-whatsapp"></i> {{ __('Show me how to cut this') }}</a>
            <a href="{{ $lbase }}/contact/" class="btn btn--ghost btn--block" data-focus-form>{{ __('Book a free demo') }}</a>
            <p class="cro-calc__note">{{ __('Based only on the numbers you entered.') }}</p>
            @include('partials.cro.result-form', ['service' => 'Loss calculator result'])
        </div>
    </div>
</section>
