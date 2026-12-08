{{-- "Get your quote" form. Variant "standard" (most pages) or "names" (/pos-software-uae/). Service options: form_options "quote_service". --}}
@if (($variant ?? 'standard') === 'names')
        <form class="form" name="quote-form" action="{{ $base }}/request-demo" method="post">
          @include('partials.form-extras')
          <div class="form__field form__field--half">
            <input type="text" name="name" placeholder="{{ __('First Name') }}" required>
          </div>
          <div class="form__field">
            <textarea name="message" rows="4" placeholder="{{ __('Message') }}"></textarea>
          </div>
          <button type="submit" class="btn btn--sm btn--block">{{ __('Send Message') }}</button>
        </form>
@else
        <form class="form" name="quote-form" action="{{ $base }}/request-demo" method="post">
          @include('partials.form-extras')
          <div class="form__field">
            <input type="text" name="name" placeholder="{{ __('Name') }}" required>
          </div>
          <div class="form__field">
            <input type="email" name="email" placeholder="{{ __('Email (optional)') }}">
          </div>
          <div class="form__field">
            <input type="tel" name="phone" placeholder="{{ __('Phone / WhatsApp Number') }}" required>
          </div>
          <div class="form__field">
            <input type="text" name="company" placeholder="{{ __('Company Name') }}">
          </div>
          <div class="form__field">
            <select name="service">
              <option value="">{{ __('Interested Service') }}</option>
              @foreach (\App\Cms\FormOptions::list('quote_service') as $option)
              <option value="{{ $option['name'] }}">{{ __($option['label'] ?: $option['name']) }}</option>
              @endforeach
            </select>
          </div>
          <div class="form__field">
            <textarea name="message" rows="4" placeholder="{{ __('Message') }}"></textarea>
          </div>
          <button type="submit" class="btn btn--sm btn--block">{{ __('Send') }}</button>
        </form>
@endif
