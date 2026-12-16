<?php

namespace App\Http\Controllers;

use App\Cms\Cms;
use App\Cms\Locale;
use App\Cms\Seo;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SchemaBlock;
use App\Support\AutoMigrate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every content URL: a page or blog post from the database, else a saved redirect / 410,
 * else the old behaviour (301 to the home page).
 */
class PageController extends Controller
{
    public function show(Request $request, string $path = ''): Response
    {
        AutoMigrate::ensure(); // a git pull deploy runs its new migrations on the first visit (cheap check otherwise)
        $slug = trim($path, '/');

        if ($page = self::findPage($slug)) {
            return self::html($request, 'cms.page', [
                'page' => $page,
                'seo' => Seo::for($page, $page->name),
                'schemaBlocks' => self::schemaBlocks($page),
            ]);
        }

        if ($slug !== 'ar' && ! str_contains(Locale::englishSlug($slug), '/') && ($post = self::findPost($slug))) {
            [$prev, $next] = self::neighbours($post);

            return self::html($request, 'cms.post', [
                'post' => $post,
                'prev' => $prev,
                'next' => $next,
                'seo' => Seo::for($post, $post->title),
                'schemaBlocks' => self::schemaBlocks($post),
            ]);
        }

        return self::redirectOrFallback($request);
    }

    private static function html(Request $request, string $view, array $data): Response
    {
        $response = response()->view($view, $data);
        $html = Locale::whatsappLinks((string) $response->getContent(), $request->getBaseUrl());

        return $response->setContent(Locale::isArabic() ? Locale::directLinks($html, $request->getBaseUrl()) : $html);
    }

    public static function findPage(string $slug): ?Page
    {
        $id = Cache::remember(Cms::cacheKey('page-id:'.$slug), 3600, fn () => Page::query()
            ->where('slug', $slug)->where('status', 'published')->value('id') ?? 0);

        return $id ? Page::query()->with(['sections', 'seo'])->find($id) : null;
    }

    public static function findPost(string $slug): ?Post
    {
        return Post::query()->live()->where('slug', $slug)->with('seo')->first();
    }

    /** Older post = previous, newer post = next (by publish time). */
    public static function neighbours(Post $post): array
    {
        $prev = self::sameLocale(Post::query()->live(), $post)->where(fn ($q) => $q->where('published_at', '<', $post->published_at)
            ->orWhere(fn ($q) => $q->where('published_at', $post->published_at)->where('id', '<', $post->id)))
            ->orderByDesc('published_at')->orderByDesc('id')->first(['id', 'slug', 'title']);
        $next = self::sameLocale(Post::query()->live(), $post)->where(fn ($q) => $q->where('published_at', '>', $post->published_at)
            ->orWhere(fn ($q) => $q->where('published_at', $post->published_at)->where('id', '>', $post->id)))
            ->orderBy('published_at')->orderBy('id')->first(['id', 'slug', 'title']);

        return [$prev, $next];
    }

    /** Only posts in the same language as $post (Arabic posts have slugs "ar/..."). */
    private static function sameLocale($query, Post $post)
    {
        return Locale::ofSlug($post->slug) === 'ar'
            ? $query->where('slug', 'like', 'ar/%')
            : $query->where('slug', 'not like', 'ar/%');
    }

    private static function schemaBlocks($owner)
    {
        return SchemaBlock::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('schemable_type')
                ->orWhere(fn ($q) => $q->where('schemable_type', $owner->getMorphClass())->where('schemable_id', $owner->id)))
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /** Saved redirect (301/302) or 410 for this path; otherwise the old catch-all: 301 to home. */
    public static function redirectOrFallback(Request $request): Response
    {
        $path = '/'.ltrim($request->getPathInfo(), '/');
        $candidates = array_unique([$path, rtrim($path, '/'), rtrim($path, '/').'/', rawurldecode($path)]);
        $redirect = Redirect::query()->whereIn('from_path', $candidates)->first();

        if ($redirect) {
            $redirect->timestamps = false;
            $redirect->increment('hits', 1, ['last_hit_at' => now()]);

            if ($redirect->status_code === 410) {
                return response()->view('errors.410', [], 410);
            }

            $to = (string) $redirect->to_url;
            if (str_starts_with($to, '/')) {
                $to = $request->getSchemeAndHttpHost().$request->getBaseUrl().$to;
            }

            return new RedirectResponse($to, $redirect->status_code === 302 ? 302 : 301);
        }

        // an Arabic page not translated yet: its English page (302, so the /ar/ URL is used once it exists)
        if (Locale::ofPath($path) === 'ar') {
            $english = Locale::englishSlug(trim($path, '/'));
            if ($english !== '' && (Page::query()->where('slug', $english)->where('status', 'published')->exists()
                || (! str_contains($english, '/') && Post::query()->live()->where('slug', $english)->exists()))) {
                return new RedirectResponse($request->getSchemeAndHttpHost().$request->getBaseUrl().Locale::path('/'.$english.'/', 'en'), 302);
            }
        }

        // the old catch-all: 301 to the home page (the Arabic home for /ar/... URLs, while it is published;
        // never back to /ar/ itself, which would loop)
        $home = Locale::ofPath($path) === 'ar' ? (Locale::pageLink('') ?? '/') : '/';
        if (trim($home, '/') === trim($path, '/')) {
            $home = '/';
        }

        return new RedirectResponse($request->getSchemeAndHttpHost().$request->getBaseUrl().$home, 301);
    }
}
