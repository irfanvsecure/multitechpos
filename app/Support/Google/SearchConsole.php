<?php

namespace App\Support\Google;

/** Google Search Console API (read-only), REST. */
class SearchConsole
{
    public function __construct(private GoogleClient $google = new GoogleClient) {}

    public function siteUrl(): string
    {
        $u = trim((string) config('services.google.gsc_site_url'));
        if ($u === '') {
            throw new GoogleException('GSC_SITE_URL is not set. Use exactly what Search Console shows: sc-domain:example.com or https://example.com/ (with the trailing slash).');
        }

        return $u;
    }

    /** @return list<string> */
    public function sites(): array
    {
        $json = $this->google->check($this->google->http()->get('https://www.googleapis.com/webmasters/v3/sites'), 'Search Console site list');

        return array_map(fn ($s) => $s['siteUrl'].' ('.$s['permissionLevel'].')', $json['siteEntry'] ?? []);
    }

    /**
     * @param  list<string>  $dimensions  query, page, country, device, date, searchAppearance
     */
    public function query(array $dimensions, string $start, string $end, int $limit = 25, ?string $queryContains = null, ?string $pageContains = null, ?string $country = null, ?string $device = null): array
    {
        $filters = [];
        foreach ([['query', 'contains', $queryContains], ['page', 'contains', $pageContains], ['country', 'equals', $country ? strtolower($country) : null], ['device', 'equals', $device ? strtoupper($device) : null]] as [$dim, $op, $val]) {
            if ($val) {
                $filters[] = ['dimension' => $dim, 'operator' => $op, 'expression' => $val];
            }
        }
        $body = ['startDate' => $start, 'endDate' => $end, 'dimensions' => $dimensions, 'rowLimit' => max(1, min(1000, $limit)), 'dataState' => 'final'];
        if ($filters) {
            $body['dimensionFilterGroups'] = [['groupType' => 'and', 'filters' => $filters]];
        }

        $url = 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($this->siteUrl()).'/searchAnalytics/query';
        $json = $this->google->check($this->google->http()->post($url, $body), 'Search Console');

        $rows = [];
        foreach ($json['rows'] ?? [] as $row) {
            $out = [];
            foreach ($dimensions as $i => $d) {
                $out[$d] = $row['keys'][$i] ?? null;
            }
            $rows[] = $out + [
                'clicks' => (int) $row['clicks'],
                'impressions' => (int) $row['impressions'],
                'ctr_percent' => round($row['ctr'] * 100, 2),
                'avg_position' => round($row['position'], 1),
            ];
        }

        return $rows;
    }
}
