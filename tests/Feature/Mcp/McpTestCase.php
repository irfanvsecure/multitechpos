<?php

namespace Tests\Feature\Mcp;

use Tests\Support\LoadsSiteContent;
use Tests\TestCase;

abstract class McpTestCase extends TestCase
{
    use LoadsSiteContent;

    protected string $secret = 'test_secret_0123456789abcdef0123456789abcdef0123456789abcdef0123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cms.mcp.secret' => $this->secret, 'cms.mcp.rate_limit' => 10000, 'app.url' => 'http://localhost']);
        $this->loadSiteContent();
        // the test client drops trailing slashes; page URLs are checked without that redirect
        $this->withoutMiddleware(\App\Http\Middleware\AddTrailingSlash::class);
    }

    /** Path of a throw-away service-account JSON key (random RSA key). */
    protected function fakeKeyFile(): string
    {
        $opts = ['private_key_bits' => 2048];
        foreach (['D:/xampp/php/extras/openssl/openssl.cnf', 'C:/xampp/php/extras/openssl/openssl.cnf'] as $cnf) {
            if (! getenv('OPENSSL_CONF') && is_file($cnf)) {
                $opts['config'] = $cnf;
                break;
            }
        }
        $pk = openssl_pkey_new($opts);
        openssl_pkey_export($pk, $pem, null, isset($opts['config']) ? ['config' => $opts['config']] : []);
        $file = tempnam(sys_get_temp_dir(), 'gk');
        file_put_contents($file, json_encode(['client_email' => 'svc@test.iam.gserviceaccount.com', 'private_key' => $pem]));

        return $file;
    }

    protected function rpc(string $method, array $params = [], int $id = 1)
    {
        return $this->postJson('/mcp/'.$this->secret, ['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params]);
    }

    /** @return array{0: bool, 1: string} [isError, text] */
    protected function tool(string $tool, array $args = []): array
    {
        $res = $this->rpc('tools/call', ['name' => $tool, 'arguments' => (object) $args]);
        $res->assertOk();
        $result = $res->json('result');
        $this->assertNotNull($result, "$tool: ".$res->getContent());

        return [(bool) $result['isError'], (string) $result['content'][0]['text']];
    }

    protected function ok(string $tool, array $args = []): mixed
    {
        [$err, $text] = $this->tool($tool, $args);
        $this->assertFalse($err, "$tool failed: $text");

        return json_decode($text, true);
    }

    protected function refused(string $tool, array $args, string $contains = ''): string
    {
        [$err, $text] = $this->tool($tool, $args);
        $this->assertTrue($err, "$tool should have been refused but returned: ".mb_substr($text, 0, 300));
        if ($contains !== '') {
            $this->assertStringContainsStringIgnoringCase($contains, $text);
        }

        return $text;
    }

    protected function pageId(string $slug): int
    {
        return \App\Models\Page::query()->where('slug', $slug)->value('id');
    }
}
