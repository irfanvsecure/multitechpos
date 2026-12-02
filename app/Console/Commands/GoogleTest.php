<?php

namespace App\Console\Commands;

use App\Support\Google\Analytics;
use App\Support\Google\GoogleClient;
use App\Support\Google\GoogleException;
use App\Support\Google\SearchConsole;
use Illuminate\Console\Command;

class GoogleTest extends Command
{
    protected $signature = 'google:test';

    protected $description = 'Check the Google service account, Analytics 4 and Search Console connection (prints no keys or tokens)';

    public function handle(): int
    {
        $ok = true;
        $client = new GoogleClient;

        $this->line('Credentials file : '.($client->credentialsPath() ?: '(GOOGLE_APPLICATION_CREDENTIALS not set)'));
        try {
            $this->line('Service account  : '.$client->serviceAccountEmail());
            $client->token();
            $this->info('Token            : OK');
        } catch (GoogleException $e) {
            $this->error('Credentials/token : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->line('GA4 property     : '.(config('services.google.ga4_property_id') ?: '(GA4_PROPERTY_ID not set)'));
        try {
            $users = (new Analytics($client))->ping();
            $this->info("GA4 API          : OK ($users active users in the last 7 days)");
        } catch (GoogleException $e) {
            $ok = false;
            $this->error('GA4 API          : '.$e->getMessage());
        }

        $this->line('Search Console   : '.(config('services.google.gsc_site_url') ?: '(GSC_SITE_URL not set)'));
        try {
            $sc = new SearchConsole($client);
            $this->line('Sites visible    : '.(implode(', ', $sc->sites()) ?: 'none (add the service account in Search Console)'));
            $rows = $sc->query([], now()->subDays(30)->toDateString(), now()->subDays(3)->toDateString(), 1);
            $this->info('Search Console API: OK ('.($rows[0]['clicks'] ?? 0).' clicks in the last ~28 days)');
        } catch (GoogleException $e) {
            $ok = false;
            $this->error('Search Console API: '.$e->getMessage());
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
