{{-- Customer testimonials from the testimonials table. Hidden until real reviews are added there. --}}
@php($testimonials = \App\Cms\Content::testimonials())
@if (count($testimonials))
    <section class="home-section home-section--light">
        <div class="wrap">
            <div class="home-head" data-reveal>
                <span class="tag">{{ __('Customer Stories') }}</span>
                <h2>{!! __('What Our <span class="text-gradient">Customers Say</span>') !!}</h2>
                <p>{{ __('Business owners across the UAE on running their shops, restaurants and pharmacies with MultiTech POS.') }}</p>
            </div>

            <div class="reviews">
                @foreach ($testimonials as $review)
                    <figure class="review" data-reveal data-tilt>
                        <i class="fas fa-quote-left review__mark" aria-hidden="true"></i>
                        <blockquote>{{ __($review['quote'] ?? '') }}</blockquote>
                        <figcaption>
                            @if (! empty($review['photo']))
                                <img src="{{ $base }}{{ $review['photo'] }}" alt="{{ $review['name'] }}" width="48" height="48" loading="lazy">
                            @else
                                <span class="review__initial" aria-hidden="true">{{ mb_substr($review['name'], 0, 1) }}</span>
                            @endif
                            <span><strong>{{ $review['name'] }}</strong>{{ __($review['business'] ?? '') }}</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif
