{{--
    Picks the interactive sections for this page (added by the layout).
    $kind - home | landing | post | general   (pages set it with @section('page_kind'))
    $slug - page URL without slashes
    Landing pages rotate between calculator / quiz / day so neighbouring pages look different.
    "mid" widgets go in a <template>; main.js moves them up into the page.
--}}
@php
    // Arabic pages (ar/...) get the same widgets as their English page
    $slug = \App\Cms\Locale::englishSlug($slug) ?: 'home';
    // banner pages that do not sell a product behave like general pages
    if ($kind === 'landing' && preg_match('/^(about-us|customers|downloads|our-blogs)$/', $slug)) {
        $kind = 'general';
    }
    $cro = \App\Cms\Cro::config();
    $industry = \App\Cms\Cro::industry($slug);
    $ind = $cro['industries'][$industry];
    $wa = 'https://wa.me/'.ltrim(config('site.phone'), '+').'?text=';

    [$mid, $end] = match ($kind) {
        'home' => ['finder', 'builder'],
        'landing' => [['calculator', 'quiz', 'day'][crc32($slug) % 3], 'builder'],
        'post' => [null, 'quiz'],
        default => [null, 'finder'],
    };
    // the ready-made day timeline: not where its copy does not fit (cro.day_only),
    // nor on a page that shows its own (day-timeline component)
    if ($mid === 'day' && (! empty($dayOnPage) || ! \App\Cms\Cro::dayFits($slug, $industry))) {
        $mid = null;
    }
    $shared = compact('ind', 'industry', 'cro', 'wa');
@endphp

@if ($mid)
    <template id="cro-mid">@include('partials.cro.'.$mid, $shared)</template>
@endif
@if ($end)
    @include('partials.cro.'.$end, $shared)
@endif
