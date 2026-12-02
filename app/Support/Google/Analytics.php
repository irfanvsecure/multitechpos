<?php

namespace App\Support\Google;

/** Google Analytics 4 Data API (read-only), REST. */
class Analytics
{
    public function __construct(private GoogleClient $google = new GoogleClient) {}

    public function propertyId(): string
    {
        $id = preg_replace('/^properties\//', '', trim((string) config('services.google.ga4_property_id')));
        if ($id === '' || ! ctype_digit($id)) {
            throw new GoogleException('GA4_PROPERTY_ID is missing or not numeric. Use the number from GA4 > Admin > Property details (not the G-XXXX measurement ID).');
        }

        return $id;
    }

    /**
     * @param  list<string>  $dimensions
     * @param  list<string>  $metrics
     * @param  list<array{start: string, end: string}>  $ranges
     */
    public function report(array $dimensions, array $metrics, array $ranges, int $limit = 25, ?string $orderBy = null, bool $desc = true, ?string $pathContains = null): array
    {
        $body = [
            'dateRanges' => array_map(fn ($r) => ['startDate' => $r['start'], 'endDate' => $r['end']], $ranges),
            'metrics' => array_map(fn ($m) => ['name' => $m], $metrics),
            'limit' => (string) max(1, min(1000, $limit)),
        ];
        if ($dimensions) {
            $body['dimensions'] = array_map(fn ($d) => ['name' => $d], $dimensions);
        }
        if ($orderBy) {
            $key = in_array($orderBy, $metrics, true) ? 'metric' : 'dimension';
            $body['orderBys'] = [[$key => [($key === 'metric' ? 'metricName' : 'dimensionName') => $orderBy], 'desc' => $desc]];
        }
        if ($pathContains) {
            $body['dimensionFilter'] = ['filter' => ['fieldName' => 'pagePath', 'stringFilter' => ['matchType' => 'CONTAINS', 'value' => $pathContains]]];
        }

        $url = 'https://analyticsdata.googleapis.com/v1beta/properties/'.$this->propertyId().':runReport';
        $res = $this->google->http()->post($url, $body);
        $json = $this->google->check($res, 'Google Analytics');

        $rows = [];
        foreach ($json['rows'] ?? [] as $row) {
            $out = [];
            foreach ($dimensions as $i => $d) {
                $out[$d] = $row['dimensionValues'][$i]['value'] ?? null;
            }
            foreach ($metrics as $i => $m) {
                $v = $row['metricValues'][$i]['value'] ?? null;
                $out[$m] = is_numeric($v) ? $v + 0 : $v;
            }
            $rows[] = $out;
        }

        return ['rows' => $rows, 'row_count' => (int) ($json['rowCount'] ?? count($rows)), 'totals' => $json['totals'] ?? null, 'currency' => $json['metadata']['currencyCode'] ?? null];
    }

    /** Verify access: one tiny report. */
    public function ping(): int
    {
        $r = $this->report([], ['activeUsers'], [['start' => '7daysAgo', 'end' => 'today']], 1);

        return (int) ($r['rows'][0]['activeUsers'] ?? 0);
    }
}
