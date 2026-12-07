<?php

namespace App\Cms\Translation;

/**
 * Finds the human-readable text in stored HTML and component options, and swaps it for a
 * translation without touching the markup around it.
 *
 * A "segment" is a run of text plus inline tags (<a>, <strong>, <span>, <i> icons ...) between two
 * block-level tags, so a sentence with a link in it is translated as one sentence. Text inside
 * alt / title / placeholder / aria-label attributes of block tags is a segment of its own.
 *
 * Every method takes a callback string => string: to collect segments, pass one that records
 * and returns its argument; to translate, pass one that looks the text up.
 */
class Segmenter
{
    private const INLINE = ['a', 'abbr', 'b', 'bdi', 'br', 'cite', 'code', 'del', 'em', 'i', 'img', 'ins', 'kbd', 'mark',
        'q', 's', 'small', 'span', 'strong', 'sub', 'sup', 'time', 'u', 'wbr'];

    private const ATTRS = ['alt', 'title', 'placeholder', 'aria-label', 'data-tooltip'];

    /** Component option keys that are never human text. */
    private const SKIP_KEYS = ['image', 'url', 'icon', 'tile', 'variant', 'actions', 'limit', 'href', 'link', 'photo', 'src'];

    public static function html(?string $html, callable $tr): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        $parts = preg_split('/(<!--.*?-->|<script\b.*?<\/script\s*>|<style\b.*?<\/style\s*>|<[^>]+>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        $run = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<' && self::isBlock($part)) {
                $out .= self::run($run, $tr).self::attrsOfTag($part, $tr);
                $run = '';
            } else {
                $run .= $part;
            }
        }

        return $out.self::run($run, $tr);
    }

    /** Recursively translate the text values of component options (keys like url/image stay). */
    public static function attrs(array|string|null $value, callable $tr, ?string $key = null): mixed
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::attrs($v, $tr, is_string($k) ? $k : $key);
            }

            return $value;
        }
        if (! is_string($value) || in_array($key, self::SKIP_KEYS, true) || ! self::hasText($value)
            || str_starts_with($value, '/') || preg_match('#^(https?:|mailto:|tel:|\$current$|fa[srbl]? )#', $value)) {
            return $value;
        }

        return str_contains($value, '<') ? self::html($value, $tr) : self::plain($value, $tr);
    }

    /** A plain string (title, FAQ question, meta description). */
    public static function plain(?string $text, callable $tr): ?string
    {
        if ($text === null || ! self::hasText($text)) {
            return $text;
        }
        preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $m);

        return $m[1].$tr($m[2]).$m[3];
    }

    /** Has words to translate (placeholders like {{phone}} do not count). */
    public static function hasText(string $text): bool
    {
        $text = preg_replace('/\{\{.*?\}\}/s', '', strip_tags($text));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (bool) preg_match('/\p{L}{2,}/u', $text);
    }

    private static function run(string $run, callable $tr): string
    {
        if (! self::hasText($run)) {
            return self::inlineAttrs($run, $tr);
        }
        preg_match('/^(\s*)(.*?)(\s*)$/su', $run, $m);

        return $m[1].$tr($m[2]).$m[3];
    }

    /** Runs without words can still carry an alt/title (e.g. a lone <img>). */
    private static function inlineAttrs(string $run, callable $tr): string
    {
        if (! str_contains($run, '<')) {
            return $run;
        }

        return preg_replace_callback('/<[^>]+>/', fn ($m) => self::attrsOfTag($m[0], $tr), $run);
    }

    private static function isBlock(string $tag): bool
    {
        if (str_starts_with($tag, '<!--') || preg_match('/^<(script|style)\b/i', $tag)) {
            return true;
        }
        if (! preg_match('#^</?\s*([a-z][a-z0-9-]*)#i', $tag, $m)) {
            return true;
        }

        return ! in_array(strtolower($m[1]), self::INLINE, true);
    }

    /** Translate text attributes of one tag. */
    private static function attrsOfTag(string $tag, callable $tr): string
    {
        if (str_starts_with($tag, '<!--') || preg_match('/^<(script|style)\b/i', $tag)) {
            return $tag;
        }

        return preg_replace_callback('/(\s(?:'.implode('|', self::ATTRS).')=")([^"]*)(")/i', function ($m) use ($tr) {
            return self::hasText($m[2]) ? $m[1].self::plain($m[2], $tr).$m[3] : $m[0];
        }, $tag);
    }
}
