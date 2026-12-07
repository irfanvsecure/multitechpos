{{-- "A day at your business with MultiTech": a scrollable timeline of what the system does --}}
<section class="cro cro-day" data-cro="day">
    <div class="wrap">
        <div class="home-head" data-reveal>
            <span class="tag"><i class="far fa-clock"></i> {{ __('A Day With MultiTech') }}</span>
            <h2>{!! __('One Day at Your <span class="text-gradient">:Place</span>, Running Itself', ['place' => e(__($ind['place']))]) !!}</h2>
            <p>{{ __('From opening to closing, here is what the system takes off your plate.') }}</p>
        </div>

        <div class="cro-day__track" data-reveal>
            @foreach ($ind['day'] as [$time, $title, $text])
                <article class="cro-day__item">
                    <p class="cro-day__time">{{ $time }}</p>
                    <h3>{{ __($title) }}</h3>
                    <p>{{ __($text) }}</p>
                </article>
            @endforeach
            <article class="cro-day__item cro-day__item--cta">
                <p class="cro-day__time"><i class="fas fa-calendar-check"></i></p>
                <h3>{{ __('Want this day in your :place?', ['place' => __($ind['place'])]) }}</h3>
                <a href="{{ $lbase }}/contact/" class="btn btn--white" data-focus-form>{{ __('See it in a free demo') }} <i class="fas fa-arrow-right"></i></a>
            </article>
        </div>

        <div class="cro-day__controls" aria-hidden="true">
            <button type="button" data-day-prev><i class="fas fa-arrow-left"></i></button>
            <button type="button" data-day-next><i class="fas fa-arrow-right"></i></button>
        </div>
    </div>
</section>
