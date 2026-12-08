{{-- Call-to-action card shown at the end of every blog post --}}
<aside class="post-cta">
    <div class="post-cta__text">
        <p class="post-cta__title">{{ __('Looking for the right POS for your business?') }}</p>
        <p>{{ __('Talk to our UAE team and get a free demo tailored to your industry. No credit card required.') }}</p>
    </div>
    <div class="post-cta__actions">
        <a href="{{ $lbase }}/contact/" class="btn btn--primary">{{ __('Book a Free Demo') }} <i class="fas fa-arrow-right"></i></a>
        <a href="tel:{{ config('site.phone') }}" class="btn btn--light btn--call" title="{{ config('site.phone_display') }}"><i class="fas fa-phone-alt"></i> {{ __('Call Now') }}</a>
        <a href="{{ config('site.whatsapp') }}" class="btn btn--light" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> {{ __('WhatsApp') }}</a>
    </div>
</aside>
