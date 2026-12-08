{{-- Demo call-to-action banner. Optional variable: $ctaTitle --}}
<section class="home-cta grid-lines">
    <div class="wrap home-cta__inner">
        <div>
            <span class="tag tag--glass"><i class="fas fa-gift"></i> {{ __('Free Demo & Setup Consultation') }}</span>
            <h2>{{ $ctaTitle ?? __('Ready to Transform Your Business?') }}</h2>
            <p>{{ __('Get a free consultation and demo of our POS solutions. Our experts will help you find the perfect system for your business needs.') }}</p>
            <ul class="cta__points">
                <li><i class="fas fa-check-circle"></i> {{ __('No Credit Card Required') }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __('Free Consultation') }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __('UAE-Based Support') }}</li>
            </ul>
        </div>
        <div class="home-cta__actions">
            <a href="{{ $lbase }}/contact/" class="btn btn--white btn--lg-pad">{{ __('Request Free Demo') }} <i class="fas fa-arrow-right"></i></a>
            <a href="tel:{{ config('site.phone') }}" class="btn btn--ghost btn--lg-pad btn--call" title="{{ config('site.phone_display') }}"><i class="fas fa-phone-alt"></i> {{ __('Call Now') }}</a>
            <a href="{{ config('site.whatsapp') }}" class="btn btn--ghost btn--lg-pad" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> {{ __('WhatsApp Us') }}</a>
        </div>
    </div>
</section>
