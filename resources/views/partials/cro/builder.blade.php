{{-- Setup builder: business, size and modules in four short steps, then a summary to send --}}
@php
    // option lists: form_options table (business_types, builder_branches, builder_counters)
    $types = array_map(fn ($b) => [$b['name'], $b['icon'] ?? 'fas fa-store'], \App\Cms\FormOptions::list('business_types'));
    // After a failed submit, read the choices back from the message this form sent (main.js writes it)
    $picked = [];
    if (str_starts_with((string) old('service'), 'Setup builder:')) {
        foreach (preg_split('/\R/', (string) old('message')) as $line) {
            [$label, $choice] = array_pad(explode(': ', $line, 2), 2, '');
            $picked[$label] = trim($choice);
        }
    }
    $pickedModules = isset($picked['Modules']) ? explode(', ', $picked['Modules']) : null;
    // values stay in English (they go to the sales team); data-label is what the visitor sees
@endphp
<section class="cro cro-builder" data-cro="builder" data-wa="{{ $wa }}" data-old="{{ old('service') }}">
    <div class="wrap cro-builder__grid">
        <div class="cro-builder__intro" data-reveal>
            <span class="tag tag--glass"><i class="fas fa-layer-group"></i> {{ __('Setup Builder') }}</span>
            <h2>{!! __('Build Your MultiTech Setup in <span class="text-gradient">One Minute</span>') !!}</h2>
            <p>{{ __('Answer three quick questions. You get a clear summary of the system that fits your business, ready to send to our team for a price.') }}</p>
            <ul class="cro-builder__perks">
                <li><i class="fas fa-check-circle"></i> {{ __('No sign-up, no email needed') }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __('Pay only for the modules you pick') }}</li>
                <li><i class="fas fa-check-circle"></i> {{ __('Free setup advice from our UAE team') }}</li>
            </ul>
        </div>

        <div class="cro-builder__card" data-reveal>
            <ol class="cro-builder__steps">
                <li class="is-active"><span>1</span> {{ __('Business') }}</li>
                <li><span>2</span> {{ __('Size') }}</li>
                <li><span>3</span> {{ __('Modules') }}</li>
                <li><span>4</span> {{ __('Your setup') }}</li>
            </ol>

            <div class="cro-builder__panel" data-step="1">
                <p class="cro-builder__q">{{ __('What kind of business do you run?') }}</p>
                <div class="cro-builder__tiles cro-builder__tiles--3">
                    @foreach ($types as [$type, $icon])
                        <label class="cro-tile">
                            <input type="radio" data-label="{{ __($type) }}" name="b_type" value="{{ $type }}" @checked($type === ($picked['Business'] ?? $ind['business']))>
                            <span><i class="{{ $icon }}"></i>{{ __($type) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="cro-builder__panel" data-step="2" hidden>
                <p class="cro-builder__q">{{ __('How many branches?') }}</p>
                <div class="cro-builder__tiles cro-builder__tiles--3">
                    @foreach (\App\Cms\FormOptions::values('builder_branches') as $v)
                        <label class="cro-tile cro-tile--sm"><input type="radio" data-label="{{ __($v) }}" name="b_branches" value="{{ $v }}" @checked($v === ($picked['Branches'] ?? (\App\Cms\FormOptions::values('builder_branches')[0] ?? '')))><span>{{ __($v) }}</span></label>
                    @endforeach
                </div>
                <p class="cro-builder__q">{{ __('How many tills or counters per branch?') }}</p>
                <div class="cro-builder__tiles cro-builder__tiles--3">
                    @foreach (\App\Cms\FormOptions::values('builder_counters') as $v)
                        <label class="cro-tile cro-tile--sm"><input type="radio" data-label="{{ __($v) }}" name="b_counters" value="{{ $v }}" @checked($v === ($picked['Counters'] ?? (\App\Cms\FormOptions::values('builder_counters')[0] ?? '')))><span>{{ __($v) }}</span></label>
                    @endforeach
                </div>
            </div>

            <div class="cro-builder__panel" data-step="3" hidden>
                <p class="cro-builder__q">{!! __('Which modules do you need? <small>We ticked the usual ones for your business.</small>') !!}</p>
                <div class="cro-builder__tiles cro-builder__tiles--2">
                    @foreach ($cro['modules'] as $key => [$label, $icon])
                        <label class="cro-tile cro-tile--check">
                            <input type="checkbox" data-label="{{ __($label) }}" name="b_modules" value="{{ $label }}" @checked($pickedModules !== null ? in_array($label, $pickedModules, true) : in_array($key, $ind['modules'], true))>
                            <span><i class="{{ $icon }}"></i>{{ __($label) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="cro-builder__panel" data-step="4" hidden>
                <p class="cro-builder__q">{{ __('Your MultiTech setup') }}</p>
                <dl class="cro-builder__summary"></dl>

                {{-- Contact details: the setup above goes with the request (main.js fills the hidden fields) --}}
                <form class="cro-builder__form" name="setup-builder" action="{{ $base }}/request-demo" method="post">
                    @include('partials.form-extras')
                    <input type="hidden" name="service" value="">
                    <input type="hidden" name="message" value="">
                    <p class="cro-builder__form-title">{{ __('Where should we send your price?') }}</p>
                    <div class="cro-builder__fields">
                        <label class="hero-form__field">
                            <span>{{ __('Your name') }}</span>
                            <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('e.g. Ahmed Khan') }}" autocomplete="name" required>
                        </label>
                        <label class="hero-form__field">
                            <span>{{ __('Email') }}</span>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="you@company.com" autocomplete="email" required>
                        </label>
                        <label class="hero-form__field">
                            <span>{!! __('Phone / WhatsApp <small>(optional)</small>') !!}</span>
                            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+971 5X XXX XXXX" autocomplete="tel" inputmode="tel">
                        </label>
                        <label class="hero-form__field">
                            <span>{!! __('Company <small>(optional)</small>') !!}</span>
                            <input type="text" name="company" value="{{ old('company') }}" placeholder="{{ __('Your business name') }}" autocomplete="organization">
                        </label>
                    </div>
                    <div class="cro-builder__send">
                        <button type="submit" class="btn btn--primary">{{ __('Get my price') }} <i class="fas fa-paper-plane"></i></button>
                        <a href="{{ config('site.whatsapp') }}" class="btn btn--light" target="_blank" rel="noopener" data-wa-out><i class="fab fa-whatsapp"></i> {{ __('Or send on WhatsApp') }}</a>
                    </div>
                    <p class="hero-form__note"><i class="fas fa-lock"></i> {{ __('We only use your details to send your price') }}</p>
                </form>
            </div>

            <div class="cro-builder__nav">
                <button type="button" class="cro-link" data-back hidden><i class="fas fa-arrow-left"></i> {{ __('Back') }}</button>
                <button type="button" class="btn btn--primary" data-next>{{ __('Next') }} <i class="fas fa-arrow-right"></i></button>
            </div>
        </div>
    </div>
</section>
