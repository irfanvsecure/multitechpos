{{--
    Small "call me back" card. Hidden until main.js shows it, 2.5 seconds after
    every page loads (not for visitors who already sent a form).
--}}
<aside class="callback" id="callback" aria-label="{{ __('Request a call back') }}" hidden>
    <button type="button" class="callback__close" data-callback-close aria-label="{{ __('Close') }}"><i class="fas fa-times"></i></button>
    <p class="callback__eyebrow"><span class="callback__dot"></span> {{ __('UAE team available :hours', ['hours' => __(setting('hours') ?? '')]) }}</p>
    <p class="callback__title">{!! __('Questions about <span data-callback-topic>the right POS</span>?') !!}</p>
    <p class="callback__text">{{ __('Leave your number. An expert calls you back with answers and a free demo, no sales pressure.') }}</p>

    <form class="callback__form" name="callback-form" action="{{ $base }}/request-demo" method="post">
        @include('partials.form-extras')
        <input type="hidden" name="service" value="">
        <input type="hidden" name="message" value="">
        <input type="text" name="name" placeholder="{{ __('Your name') }}" autocomplete="name" aria-label="{{ __('Your name') }}" required>
        <input type="tel" name="phone" placeholder="+971 5X XXX XXXX" autocomplete="tel" inputmode="tel" aria-label="{{ __('Phone or WhatsApp') }}" required>
        <button type="submit" class="btn btn--primary btn--block">{{ __('Call Me Back') }} <i class="fas fa-phone-alt"></i></button>
    </form>
    <a href="{{ config('site.whatsapp') }}" class="callback__wa" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> {{ __('Prefer WhatsApp? Chat now') }}</a>
</aside>
