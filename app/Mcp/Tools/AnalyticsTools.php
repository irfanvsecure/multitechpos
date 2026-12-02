<?php

namespace App\Mcp\Tools;

use App\Mcp\ToolError;
use App\Mcp\ToolSet;
use App\Support\Google\Analytics;
use App\Support\Google\GoogleException;
use App\Support\Google\SearchConsole;
use Illuminate\Http\Client\ConnectionException;

/** Read-only Google Analytics 4 and Search Console. Nothing here changes the site or Google. */
class AnalyticsTools extends ToolSet
{
    public function tools(): array
    {
        return [
            $this->read('get_analytics_summary', 'Google Analytics 4 overview for the last N days vs the N days before: users, sessions, page views, engagement rate, average session time, key events, plus top pages and top traffic sources. Read-only; never estimate numbers if it errors, report the error.', [
                'days' => self::i('Days to look back (default 28, 1-365)'),
            ], [], fn ($a) => $this->summary($a), true),

            $this->read('get_analytics_report', 'Custom Google Analytics 4 report. Dimensions e.g. pagePath, sessionDefaultChannelGroup, sessionSource, country, city, deviceCategory, date, eventName, landingPage. Metrics e.g. activeUsers, sessions, screenPageViews, engagementRate, averageSessionDuration, keyEvents, eventCount, bounceRate.', [
                'dimensions' => self::a('GA4 dimension names (max 9)'),
                'metrics' => self::a('GA4 metric names (default sessions, activeUsers)'),
                'days' => self::i('Days back from today (default 28). Ignored when start_date is given.'),
                'start_date' => self::s('YYYY-MM-DD'),
                'end_date' => self::s('YYYY-MM-DD (default today)'),
                'order_by' => self::s('A metric or dimension from this report (default: first metric, descending)'),
                'ascending' => self::b('Sort ascending (default false)'),
                'limit' => self::i('Rows, default 25, max 1000'),
                'path_contains' => self::s('Only pages whose path contains this text, e.g. /blog/'),
            ], [], fn ($a) => $this->report($a), true),

            $this->read('get_search_queries', 'Google Search Console performance: clicks, impressions, CTR and average position. Group by query (default), page, country, device or date. Data lags about 2-3 days.', [
                'dimensions' => self::a('Any of: query, page, country, device, date (default [query])'),
                'days' => self::i('Days back (default 28, max 480). Ends 2 days ago.'),
                'start_date' => self::s('YYYY-MM-DD'),
                'end_date' => self::s('YYYY-MM-DD'),
                'limit' => self::i('Rows, default 25, max 1000'),
                'query_contains' => self::s('Only queries containing this text'),
                'page_contains' => self::s('Only pages whose URL contains this text'),
                'country' => self::s('3-letter country code, e.g. are, pak, usa'),
                'device' => self::e('Device', ['DESKTOP', 'MOBILE', 'TABLET']),
            ], [], fn ($a) => $this->queries($a), true),
        ];
    }

    private function days(array $a, int $default = 28, int $max = 365): int
    {
        return max(1, min($max, (int) ($a['days'] ?? $default)));
    }

    private function date(?string $d, string $field): ?string
    {
        if ($d === null || $d === '') {
            return null;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || ! strtotime($d)) {
            throw new ToolError("$field must be YYYY-MM-DD.");
        }

        return $d;
    }

    /** Run a Google call and turn setup problems into a readable tool error. */
    private function guarded(\Closure $fn): array
    {
        try {
            return $fn();
        } catch (GoogleException $e) {
            throw new ToolError($e->getMessage());
        } catch (ConnectionException) {
            throw new ToolError('Could not reach Google. Try again in a moment.');
        }
    }

    private function summary(array $a): array
    {
        $n = $this->days($a);
        $ga = new Analytics;
        $cur = ['start' => "{$n}daysAgo", 'end' => 'today'];
        $prev = ['start' => (2 * $n).'daysAgo', 'end' => ($n + 1).'daysAgo'];
        $metrics = ['activeUsers', 'sessions', 'screenPageViews', 'engagementRate', 'averageSessionDuration', 'keyEvents'];

        return $this->guarded(function () use ($ga, $n, $cur, $prev, $metrics) {
            $totals = fn (array $range) => $ga->report([], $metrics, [$range], 1)['rows'][0] ?? array_fill_keys($metrics, 0);
            $now = $totals($cur);
            $before = $totals($prev);
            $change = [];
            foreach ($metrics as $m) {
                $change[$m] = $before[$m] ? round(($now[$m] - $before[$m]) / $before[$m] * 100, 1).'%' : null;
            }

            return [
                'period' => "last $n days (vs the $n days before)",
                'totals' => $now,
                'previous' => $before,
                'change' => $change,
                'top_pages' => $ga->report(['pagePath'], ['screenPageViews', 'activeUsers'], [$cur], 10, 'screenPageViews')['rows'],
                'top_sources' => $ga->report(['sessionDefaultChannelGroup'], ['sessions', 'activeUsers'], [$cur], 10, 'sessions')['rows'],
            ];
        });
    }

    private function report(array $a): array
    {
        $dims = array_values(array_filter((array) ($a['dimensions'] ?? []), 'is_string'));
        $metrics = array_values(array_filter((array) ($a['metrics'] ?? ['sessions', 'activeUsers']), 'is_string')) ?: ['sessions'];
        if (count($dims) > 9 || count($metrics) > 10) {
            throw new ToolError('At most 9 dimensions and 10 metrics.');
        }
        foreach (array_merge($dims, $metrics) as $name) {
            if (! preg_match('/^[A-Za-z][A-Za-z0-9_:]{0,80}$/', $name)) {
                throw new ToolError("Invalid field name '$name'.");
            }
        }
        $start = $this->date($a['start_date'] ?? null, 'start_date') ?? $this->days($a).'daysAgo';
        $end = $this->date($a['end_date'] ?? null, 'end_date') ?? 'today';
        $ga = new Analytics;

        return $this->guarded(fn () => $ga->report(
            $dims, $metrics, [['start' => $start, 'end' => $end]], (int) ($a['limit'] ?? 25),
            $a['order_by'] ?? $metrics[0], ! ($a['ascending'] ?? false), isset($a['path_contains']) ? (string) $a['path_contains'] : null,
        ) + ['range' => "$start to $end"]);
    }

    private function queries(array $a): array
    {
        $dims = array_values(array_filter((array) ($a['dimensions'] ?? ['query']), 'is_string')) ?: ['query'];
        foreach ($dims as $d) {
            if (! in_array($d, ['query', 'page', 'country', 'device', 'date', 'searchAppearance'], true)) {
                throw new ToolError("Unknown dimension '$d'. Use query, page, country, device or date.");
            }
        }
        $end = $this->date($a['end_date'] ?? null, 'end_date') ?? now()->subDays(2)->toDateString();
        $start = $this->date($a['start_date'] ?? null, 'start_date') ?? date('Y-m-d', strtotime($end.' -'.($this->days($a, 28, 480) - 1).' days'));
        $sc = new SearchConsole;

        return $this->guarded(fn () => [
            'site' => $sc->siteUrl(),
            'range' => "$start to $end",
            'rows' => $sc->query($dims, $start, $end, (int) ($a['limit'] ?? 25), $a['query_contains'] ?? null, $a['page_contains'] ?? null, $a['country'] ?? null, $a['device'] ?? null),
        ]);
    }
}
