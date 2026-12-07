<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Translation work files, so translators handle short numeric ids instead of long English keys.
 *
 *   prepare  source/content-07.json      -> work/content-07.src.json   {"1": "English", ...}
 *   check    work/content-07.ar*.json    -> lists missing ids, lost placeholders / tags / links
 *   merge    work/content-07.ar*.json    -> tm/content-07.json         {"English": "Arabic", ...}
 *
 * A translator may split the output in parts: content-07.ar.1.json, content-07.ar.2.json ...
 */
class CmsArWork extends Command
{
    protected $signature = 'cms:ar-work {action : prepare|check|merge} {name? : e.g. content-07 or data (default: all)}';

    protected $description = 'Prepare, check and merge Arabic translation work files';

    private string $dir;

    public function handle(): int
    {
        $this->dir = base_path('database/content-ar');
        File::ensureDirectoryExists($this->dir.'/work');
        File::ensureDirectoryExists($this->dir.'/tm');

        $names = $this->argument('name') ? [$this->argument('name')]
            : array_map(fn ($f) => basename($f, '.json'), glob($this->dir.'/source/*.json') ?: []);

        $failed = false;
        foreach ($names as $name) {
            $failed = ! match ($this->argument('action')) {
                'prepare' => $this->prepare($name),
                'check' => $this->check($name, true),
                'merge' => $this->merge($name),
                default => $this->error('Unknown action') ?? false,
            } || $failed;
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function source(string $name): array
    {
        $file = "{$this->dir}/source/$name.json";
        if (! is_file($file)) {
            throw new \RuntimeException("No source file $file");
        }

        return array_keys(json_decode(File::get($file), true));
    }

    private function prepare(string $name): bool
    {
        $numbered = [];
        foreach ($this->source($name) as $i => $text) {
            $numbered[(string) ($i + 1)] = $text;
        }
        File::put("{$this->dir}/work/$name.src.json", json_encode($numbered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        $this->info("$name: ".count($numbered).' strings -> work/'.$name.'.src.json');

        return true;
    }

    /** @return array<string, string> id => Arabic, from every part file */
    private function translations(string $name): array
    {
        $out = [];
        $files = glob("{$this->dir}/work/$name.ar.json") ?: [];
        $files = array_merge($files, glob("{$this->dir}/work/$name.ar.*.json") ?: []);
        foreach ($files as $file) {
            $data = json_decode(File::get($file), true);
            if (! is_array($data)) {
                throw new \RuntimeException('Not valid JSON: '.basename($file).' ('.json_last_error_msg().')');
            }
            foreach ($data as $id => $ar) {
                $out[(string) $id] = (string) $ar;
            }
        }

        return $out;
    }

    private function check(string $name, bool $report): bool
    {
        $source = $this->source($name);
        try {
            $ar = $this->translations($name);
        } catch (\RuntimeException $e) {
            $this->error("$name: ".$e->getMessage());

            return false;
        }
        $problems = [];
        foreach ($source as $i => $en) {
            $id = (string) ($i + 1);
            $tr = $ar[$id] ?? null;
            if ($tr === null || trim($tr) === '') {
                $problems[] = "#$id missing";

                continue;
            }
            foreach (self::problems($en, $tr) as $p) {
                $problems[] = "#$id $p";
            }
        }
        $extra = array_diff(array_keys($ar), array_map(fn ($i) => (string) ($i + 1), array_keys($source)));
        if ($extra) {
            $problems[] = 'unknown ids: '.implode(', ', array_slice($extra, 0, 20));
        }

        if ($report) {
            if ($problems) {
                $this->warn("$name: ".count($problems).' problem(s), '.count($ar).'/'.count($source).' translated');
                foreach (array_slice($problems, 0, 60) as $p) {
                    $this->line('  '.$p);
                }
            } else {
                $this->info("$name: OK (".count($source).' strings)');
            }
        }

        return ! $problems;
    }

    /** Placeholders, tags and link targets must survive translation unchanged. */
    public static function problems(string $en, string $ar): array
    {
        $out = [];
        preg_match_all('/\{\{.*?\}\}/s', $en, $a);
        preg_match_all('/\{\{.*?\}\}/s', $ar, $b);
        $pa = $a[0];
        $pb = $b[0];
        sort($pa);
        sort($pb);
        if ($pa !== $pb) {
            $out[] = 'placeholders differ: '.implode(' ', array_diff($pa, $pb) ?: $pb);
        }
        $tags = fn ($s) => preg_match_all('#</?([a-z][a-z0-9]*)\b#i', $s, $m) ? array_count_values(array_map('strtolower', $m[1])) : [];
        $ta = $tags($en);
        $tb = $tags($ar);
        ksort($ta);
        ksort($tb);
        if ($ta !== $tb) {
            $out[] = 'tags differ';
        }
        $attr = fn ($s) => preg_match_all('/\s(?:href|src|class|id)="[^"]*"/i', $s, $m) ? $m[0] : [];
        $aa = $attr($en);
        $ab = $attr($ar);
        sort($aa);
        sort($ab);
        if ($aa !== $ab) {
            $out[] = 'href/src/class/id attributes changed';
        }
        if (preg_match('/[a-z]{3,}/i', strip_tags($en)) && ! preg_match('/\p{Arabic}/u', $ar)
            && preg_match('/\b(the|and|for|your|with|our|you)\b/i', $en)) {
            $out[] = 'looks untranslated';
        }

        return $out;
    }

    private function merge(string $name): bool
    {
        if (! $this->check($name, true)) {
            $this->error("$name: not merged, fix the problems first.");

            return false;
        }
        $ar = $this->translations($name);
        $pairs = [];
        foreach ($this->source($name) as $i => $en) {
            $pairs[$en] = $ar[(string) ($i + 1)];
        }
        $target = $name === 'data' ? lang_path('ar.json') : "{$this->dir}/tm/$name.json";
        // never lose translations already merged: new pairs are added to the file, and update the same English keys
        if (is_file($target)) {
            $existing = json_decode(File::get($target), true) ?: [];
            $pairs = $name === 'data' ? $existing + $pairs : array_merge($existing, $pairs);
        }
        File::put($target, json_encode($pairs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        $this->info("$name: merged ".count($pairs).' -> '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $target));

        return true;
    }
}
