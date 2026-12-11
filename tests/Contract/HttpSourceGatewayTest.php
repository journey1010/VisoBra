<?php

namespace Tests\Contract;

use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\SourceUnavailable;
use App\Scraping\Domain\Source;
use App\Scraping\Domain\Sources;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Fixtures;
use Tests\TestCase;

class HttpSourceGatewayTest extends TestCase
{
    private function gateway(): SourceGateway
    {
        return app(SourceGateway::class);
    }

    private function fast(Source $s): Source
    {
        return new Source($s->name, $s->url, $s->method, $s->params, $s->expectedKeys, $s->recordPath, $s->binary, $s->fieldMap, $s->retries, 0, 5);
    }

    public function test_post_source_sends_defaults_merged_with_overrides_and_returns_the_payload(): void
    {
        $fixture = Fixtures::load('contrataciones');
        Http::fake(['*' => Http::response($fixture, 200)]);

        $result = $this->gateway()->fetch($this->fast(Sources::contrataciones()), ['id' => 294474]);

        $this->assertEquals($fixture, $result);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === Sources::contrataciones()->url
            && $r->data() == ['id' => 294474, 'vers' => 'v2']);
    }

    public function test_get_source_sends_params_as_query_string(): void
    {
        Http::fake(['*' => Http::response(Fixtures::load('geobra'), 200)]);

        $this->gateway()->fetch($this->fast(Sources::geobra(1)), ['where' => "UPPER(COD_UNICO) LIKE '%1%'"]);

        Http::assertSent(function (Request $r) {
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);
            return $r->method() === 'GET'
                && str_contains($r->url(), '/MapServer/1/query')
                && $q['f'] === 'json'
                && $q['where'] === "UPPER(COD_UNICO) LIKE '%1%'";
        });
    }

    public function test_returns_null_when_the_payload_misses_an_expected_key(): void
    {
        Http::fake(['*' => Http::response(Fixtures::withoutKey('fotos', 'RUTA_FOTO_3'), 200)]);

        $this->assertNull($this->gateway()->fetch($this->fast(Sources::fotos())));
    }

    public function test_returns_null_for_empty_or_non_json_bodies(): void
    {
        Http::fake(['*' => Http::sequence()->push([], 200)->push('<html>', 200)]);

        $this->assertNull($this->gateway()->fetch($this->fast(Sources::fotos())));
        $this->assertNull($this->gateway()->fetch($this->fast(Sources::fotos())));
    }

    public function test_server_errors_retry_then_raise_a_single_exception_type(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        try {
            $this->gateway()->fetch($this->fast(Sources::fotos()));
            $this->fail('expected SourceUnavailable');
        } catch (SourceUnavailable $e) {
            $this->assertStringContainsString('500', $e->getMessage());
        }

        Http::assertSentCount(3);
    }

    public function test_single_attempt_server_error_raises_the_same_exception_type(): void
    {
        Http::fake(['*' => Http::response('boom', 503)]);
        $source = new Source('x', 'https://example.test/x', 'POST', [], ['a'], '0', false, [], 1, 0, 5);

        $this->expectException(SourceUnavailable::class);
        $this->gateway()->fetch($source);
    }

    public function test_connection_failures_are_wrapped(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $this->expectException(SourceUnavailable::class);
        $this->gateway()->fetch($this->fast(Sources::fotos()));
    }

    public function test_binary_source_returns_the_raw_body_for_the_expected_media_type_with_or_without_prefix(): void
    {
        $type = Sources::obrasExcel()->expectedKeys[0];
        Http::fake(['*' => Http::sequence()
            ->push('bytes-1', 200, ['Content-Type' => $type])
            ->push('bytes-2', 200, ['Content-Type' => 'application/' . $type])
            ->push('<html>', 200, ['Content-Type' => 'text/html'])]);
        $source = $this->fast(Sources::obrasExcel());

        $this->assertSame('bytes-1', $this->gateway()->fetch($source));
        $this->assertSame('bytes-2', $this->gateway()->fetch($source));
        $this->assertNull($this->gateway()->fetch($source));
    }

    public function test_unsupported_method_is_a_programming_error(): void
    {
        Http::fake();
        $source = new Source('x', 'https://example.test/x', 'PUT', [], ['a'], '0');

        $this->expectException(\InvalidArgumentException::class);
        $this->gateway()->fetch($source);
    }
}
