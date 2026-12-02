<?php

namespace Tests\Feature\Mcp;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Google calls are faked: this proves our requests and error handling, not the live connection (use php artisan google:test). */
class AnalyticsToolsTest extends McpTestCase
{
    private string $keyFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->keyFile = $this->fakeKeyFile();
        config(['services.google' => ['credentials' => $this->keyFile, 'ga4_property_id' => '123456789', 'gsc_site_url' => 'sc-domain:example.com']]);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        @unlink($this->keyFile);
        parent::tearDown();
    }

    private function fakeGoogle(): void
    {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'analyticsdata.googleapis.com/*' => Http::response([
                'rowCount' => 1,
                'rows' => [['dimensionValues' => [['value' => '/pos/']], 'metricValues' => [['value' => '120'], ['value' => '0.5']]]],
            ]),
            'www.googleapis.com/webmasters/*' => Http::response(['rows' => [['keys' => ['pos software uae'], 'clicks' => 7, 'impressions' => 300, 'ctr' => 0.0233, 'position' => 8.42]]]),
        ]);
    }

    public function test_report_and_search_queries(): void
    {
        $this->fakeGoogle();
        $r = $this->ok('get_analytics_report', ['dimensions' => ['pagePath'], 'metrics' => ['screenPageViews', 'engagementRate'], 'limit' => 5]);
        $this->assertSame(['pagePath' => '/pos/', 'screenPageViews' => 120, 'engagementRate' => 0.5], $r['rows'][0]);

        $q = $this->ok('get_search_queries', ['limit' => 5, 'query_contains' => 'pos']);
        $this->assertSame(['query' => 'pos software uae', 'clicks' => 7, 'impressions' => 300, 'ctr_percent' => 2.33, 'avg_position' => 8.4], $q['rows'][0]);
        $this->assertSame('sc-domain:example.com', $q['site']);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'properties/123456789:runReport') && $req->hasHeader('Authorization', 'Bearer tok'));
        Http::assertSent(fn ($req) => str_contains($req->url(), 'sites/sc-domain%3Aexample.com/searchAnalytics/query') && $req['rowLimit'] === 5);
    }

    public function test_summary(): void
    {
        $this->fakeGoogle();
        $s = $this->ok('get_analytics_summary', ['days' => 7]);
        $this->assertArrayHasKey('totals', $s);
        $this->assertArrayHasKey('top_pages', $s);
    }

    public function test_setup_problems_are_readable_errors(): void
    {
        config(['services.google.ga4_property_id' => 'G-5GP3V1DHG8']);
        $this->refused('get_analytics_summary', [], 'GA4_PROPERTY_ID');

        config(['services.google.credentials' => '/nope/missing.json']);
        $this->refused('get_search_queries', [], 'not found');

        config(['services.google.credentials' => $this->keyFile, 'services.google.ga4_property_id' => '1']);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'analyticsdata.googleapis.com/*' => Http::response(['error' => ['message' => 'User does not have access']], 403),
        ]);
        $msg = $this->refused('get_analytics_report', [], 'svc@test.iam.gserviceaccount.com');
        $this->assertStringNotContainsString('PRIVATE KEY', $msg);
    }

    public function test_bad_input_is_refused(): void
    {
        $this->refused('get_analytics_report', ['dimensions' => ['bad name;']], 'Invalid field');
        $this->refused('get_search_queries', ['dimensions' => ['nope']], 'Unknown dimension');
        $this->refused('get_search_queries', ['start_date' => 'yesterday'], 'YYYY-MM-DD');
    }
}
