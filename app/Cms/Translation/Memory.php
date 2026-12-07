<?php

namespace App\Cms\Translation;

use Illuminate\Support\Facades\File;

/**
 * English => Arabic translation memory: database/content-ar/tm/*.json (page and post text)
 * plus lang/ar.json (interface text and shared data). Lookups ignore differences in whitespace,
 * so a re-indented section still finds its translation.
 */
class Memory
{
    /** @var array<string, string> */
    private array $exact = [];

    /** @var array<string, string> */
    private array $loose = [];

    /** @var array<string, true> */
    public array $missing = [];

    public static function load(): self
    {
        $memory = new self;
        $files = glob(base_path('database/content-ar/tm/*.json')) ?: [];
        $files[] = lang_path('ar.json');
        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }
            $pairs = json_decode(File::get($file), true);
            if (! is_array($pairs)) {
                throw new \RuntimeException("Not valid JSON: $file");
            }
            foreach ($pairs as $en => $ar) {
                if (is_string($ar) && trim($ar) !== '') {
                    $memory->exact[$en] = $ar;
                    $memory->loose[self::key($en)] = $ar;
                }
            }
        }

        return $memory;
    }

    public function has(string $text): bool
    {
        return isset($this->exact[$text]) || isset($this->loose[self::key($text)]);
    }

    /** The Arabic text, or the English one (recorded in $missing) when there is none. */
    public function get(string $text): string
    {
        $ar = $this->exact[$text] ?? $this->loose[self::key($text)] ?? null;
        if ($ar === null) {
            $this->missing[$text] = true;

            return $text;
        }

        return $ar;
    }

    public function count(): int
    {
        return count($this->exact);
    }

    private static function key(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
