{{--
    "A day at your business with MultiTech": a scrollable timeline of what the system does.
    The industry copy comes from config/cro.php ($ind); the day-timeline component passes $day
    (tag, heading, highlight, text, items [{time, title, text}], cta_heading, cta_button) to write it per page.
    Every text is escaped.
--}}
@php
    $day = $day ?? [];
    $place = __($ind['place']);
    $items = $day['items'] ?? array_map(fn ($i) => ['time' => $i[0], 'title' => $i[1], 'text' => $i[2]], $ind['day']);
    if (filled($day['heading'] ?? null)) {
        $heading = e(__($day['heading']));
        $highlight = filled($day['highlight'] ?? null) ? e(__($day['highlight'])) : '';
        if ($highlight !== '' && ($pos = mb_strpos($heading, $highlight)) !== false) {
            $heading = mb_substr($heading, 0, $pos).'<span class="text-gradient">'.$highlight.'</span>'.mb_substr($heading, $pos + mb_strlen($highlight));
        }
    } else {
        $heading = __('One Day at Your <span class="text-gradient">:Place</span>, Running Itself', ['place' => e(filled($day['highlight'] ?? null) ? __($day['highlight']) : $place)]);
    }
@endphp
<section class="cro cro-day" data-cro="day">
    <div class="wrap">
        <div class="home-head" data-reveal>
            <span class="tag"><i class="far fa-clock"></i> {{ __($day['tag'] ?? 'A Day With MultiTech') }}</span>
            <h2>{!! $heading !!}</h2>
            <p>{{ __($day['text'] ?? 'From opening to closing, here is what the system takes off your plate.') }}</p>
        </div>

        <div class="cro-day__track" data-reveal>
            @foreach ($items as $item)
                <article class="cro-day__item">
                    <p class="cro-day__time">{{ $item['time'] }}</p>
                    <h3>{{ __($item['title']) }}</h3>
                    <p>{{ __($item['text']) }}</p>
                </article>
            @endforeach
            <article class="cro-day__item cro-day__item--cta">
                <p class="cro-day__time"><i class="fas fa-calendar-check"></i></p>
                <h3>{{ filled($day['cta_heading'] ?? null) ? __($day['cta_heading']) : __('Want this day in your :place?', ['place' => filled($day['highlight'] ?? null) ? __($day['highlight']) : $place]) }}</h3>
                <a href="{{ $lbase }}/contact/" class="btn btn--white" data-focus-form>{{ __($day['cta_button'] ?? 'See it in a free demo') }} <i class="fas fa-arrow-right"></i></a>
            </article>
        </div>

        <div class="cro-day__controls" aria-hidden="true">
            <button type="button" data-day-prev><i class="fas fa-arrow-left"></i></button>
            <button type="button" data-day-next><i class="fas fa-arrow-right"></i></button>
        </div>
    </div>
</section>
