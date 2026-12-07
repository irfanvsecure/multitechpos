{{-- 30-second check: four yes/no questions, then a score and the next step --}}
<section class="cro cro-quiz" data-cro="quiz" data-wa="{{ $wa }}" data-place="{{ __($ind['place']) }}" data-place-en="{{ $ind['place'] }}">
    <div class="wrap">
        <div class="cro-quiz__card" data-reveal>
            <span class="tag tag--glass"><i class="fas fa-stopwatch"></i> {{ __('30-Second Check') }}</span>
            <h2>{!! __('Is Your :Place <span class="text-gradient">Outgrowing</span> Its Current System?', ['place' => e(__($ind['place']))]) !!}</h2>
            <p class="cro-quiz__intro">{{ __('Answer :count quick questions and get your score.', ['count' => count($ind['quiz'])]) }}</p>

            <div class="cro-quiz__progress" aria-hidden="true">
                @foreach ($ind['quiz'] as $q)
                    <span></span>
                @endforeach
            </div>

            @foreach ($ind['quiz'] as $i => $q)
                <div class="cro-quiz__q" data-q="{{ $i }}" data-en="{{ $q }}" @if ($i > 0) hidden @endif>
                    <p class="cro-quiz__num">{{ __('Question :number of :total', ['number' => $i + 1, 'total' => count($ind['quiz'])]) }}</p>
                    <p class="cro-quiz__text">{{ __($q) }}</p>
                    <div class="cro-quiz__answers">
                        <button type="button" class="cro-quiz__btn" data-answer="1">{{ __('Yes') }}</button>
                        <button type="button" class="cro-quiz__btn" data-answer="0">{{ __('No') }}</button>
                    </div>
                </div>
            @endforeach

            <div class="cro-quiz__result" hidden aria-live="polite">
                <div class="cro-quiz__ring"><span data-score>0</span><small>/{{ count($ind['quiz']) }}</small></div>
                <div>
                    <p class="cro-quiz__verdict" data-verdict></p>
                    <p class="cro-quiz__advice" data-advice></p>
                    <div class="cro-quiz__actions">
                        <a href="{{ $lbase }}/contact/" class="btn btn--primary" data-focus-form>{{ __('Book a free demo') }} <i class="fas fa-arrow-right"></i></a>
                        <a href="{{ config('site.whatsapp') }}" class="btn btn--ghost" target="_blank" rel="noopener" data-wa-out><i class="fab fa-whatsapp"></i> {{ __('Ask on WhatsApp') }}</a>
                        <button type="button" class="cro-link cro-link--light" data-restart>{{ __('Start again') }}</button>
                    </div>
                    @include('partials.cro.result-form', ['service' => '30-second check result'])
                </div>
            </div>
        </div>
    </div>
</section>
