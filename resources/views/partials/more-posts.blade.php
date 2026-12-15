{{-- Blog page: every live post and guide page in this language that the hand-picked grid above does not link to,
     so no article is orphaned or buried behind previous/next links. Expects $posts, $base. --}}
@if ($posts->isNotEmpty())
<section class="section section--p10">
  <div class="container">
    <h2 class="title text-center">{{ __('More Articles') }}</h2>
    <div class="post-grid">
      @foreach ($posts as $post)
      <article class="post-card">
        @if ($post->cover_image)
        <a href="{{ $base }}{{ $post->path }}" class="post-card__img" tabindex="-1" aria-hidden="true"><img src="{{ $base }}{{ $post->cover_image }}" alt="{{ $post->title }}" loading="lazy"></a>
        @endif
        <h3 class="post-card__title"><a href="{{ $base }}{{ $post->path }}">{{ $post->title }}</a></h3>
      </article>
      @endforeach
    </div>
  </div>
</section>
@endif
