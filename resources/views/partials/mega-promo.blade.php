{{-- Small "book a demo" card shown inside the mega menus --}}
<div class="mega__promo">
    <span class="mega__promo-badge">{{ __('Free demo') }}</span>
    <p class="mega__promo-title">{{ __('See MultiTech POS in action') }}</p>
    <p class="mega__promo-text">{{ __('A walkthrough tailored to your business by our UAE team. No credit card required.') }}</p>
    <a href="{{ $lbase }}/contact/" class="btn btn--primary btn--sm-pad">{{ __('Book a Free Demo') }}</a>
    <a href="tel:{{ config('site.phone') }}" class="mega__promo-call"><i class="fas fa-phone-alt"></i> {{ config('site.phone_display') }}</a>
</div>
