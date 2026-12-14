{{--
    "A Day With MultiTech" timeline written for this page (day-timeline component). Texts left out use the
    page's industry copy from config/cro.php. A page with this component does not get the automatic one.
--}}
@php
    $slug = (string) ($cmsPage->slug ?? trim($current, '/'));
    $ind = \App\Cms\Cro::config()['industries'][\App\Cms\Cro::industry($slug)];
    $day = [];
    foreach (['tag', 'heading', 'highlight', 'text', 'items', 'cta_heading', 'cta_button'] as $key) {
        if (isset($$key) && $$key !== '' && $$key !== []) {
            $day[$key] = $$key;
        }
    }
@endphp
@include('partials.cro.day', ['ind' => $ind, 'day' => $day])
