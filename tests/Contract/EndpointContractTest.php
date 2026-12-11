<?php

namespace Tests\Contract;

use App\Exceptions\DataHandlerException;
use App\Services\Contracts\MapsObraFields;
use App\Services\Contracts\ScrapingEndpoint;
use App\Services\ContratacionesEndpoint;
use App\Services\ExcelEndpoint;
use App\Services\FotoEndpoint;
use App\Services\GeobraEndpoint;
use App\Services\HttpClient;
use App\Services\ObrasEndpoint;
use App\Services\ObrasSsiEndpoint;
use App\Services\SpreedSheetHandler;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Fixtures;
use Tests\TestCase;

/**
 * Golden contract: tests/Fixtures/contracts/endpoints.json is the pre-refactor baseline
 * (url, method, default params, expected response keys, field map).
 */
class EndpointContractTest extends TestCase
{
    private const FIXTURES = [
        'obras' => 'obras_list',
        'obras_ssi' => 'obras_ssi',
        'contrataciones' => 'contrataciones',
        'fotos' => 'fotos',
        'geobra' => 'geobra',
    ];

    private const CLASSES = [
        'obras' => ObrasEndpoint::class,
        'obras_ssi' => ObrasSsiEndpoint::class,
        'contrataciones' => ContratacionesEndpoint::class,
        'fotos' => FotoEndpoint::class,
        'geobra' => GeobraEndpoint::class,
        'excel' => ExcelEndpoint::class,
    ];

    private static function golden(): array
    {
        return json_decode(file_get_contents(__DIR__ . '/../Fixtures/contracts/endpoints.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    private function make(string $name): ScrapingEndpoint
    {
        $class = self::CLASSES[$name];
        $http = new HttpClient();

        return $name === 'excel' ? new $class($http, new SpreedSheetHandler()) : new $class($http);
    }

    public static function allEndpoints(): array
    {
        return array_map(fn ($name) => [$name], array_combine(array_keys(self::CLASSES), array_keys(self::CLASSES)));
    }

    /** Endpoints whose validateFormat is pure (Geobra hits the DB, Excel checks a header). */
    public static function jsonEndpoints(): array
    {
        return array_map(fn ($name) => [$name], array_combine(
            ['obras', 'obras_ssi', 'contrataciones', 'fotos'],
            ['obras', 'obras_ssi', 'contrataciones', 'fotos'],
        ));
    }

    #[DataProvider('allEndpoints')]
    public function test_implements_scraping_contract(string $name): void
    {
        $this->assertInstanceOf(ScrapingEndpoint::class, $this->make($name));
    }

    #[DataProvider('allEndpoints')]
    public function test_defaults_match_golden_contract(string $name): void
    {
        $golden = self::golden()[$name];
        $endpoint = $this->make($name);

        $this->assertSame($golden['class'], $endpoint::class);
        $this->assertSame($golden['url'], $endpoint->getUrl());
        $this->assertSame($golden['method'], strtolower($endpoint->getMethod()));
        $this->assertEquals($golden['params'], $endpoint->getParams());
        $this->assertEquals($golden['expected_keys'], array_values($endpoint->getExpectedKeys()));
    }

    #[DataProvider('allEndpoints')]
    public function test_change_params_overrides_only_given_keys(string $name): void
    {
        $endpoint = $this->make($name);
        $before = $endpoint->getParams();
        $key = array_key_last($before);

        $endpoint->changeParams([$key => 'changed']);

        $expected = $before;
        $expected[$key] = 'changed';
        $this->assertEquals($expected, $endpoint->getParams());
    }

    public function test_geobra_where_param_is_wrapped_in_like_clause(): void
    {
        $endpoint = $this->make('geobra');
        $endpoint->changeParams(['where' => 2192666]);

        $this->assertSame("UPPER(COD_UNICO) LIKE '%2192666%'", $endpoint->getParams()['where']);
    }

    public function test_geobra_url_points_to_requested_map_server_layer(): void
    {
        /** @var GeobraEndpoint $endpoint */
        $endpoint = $this->make('geobra');

        $this->assertStringEndsWith('/MapServer/0/query', $endpoint->setUrl(0));
        $this->assertStringEndsWith('/MapServer/1/query', $endpoint->setUrl(1));
    }

    #[DataProvider('allEndpoints')]
    public function test_obras_field_map_matches_golden_contract(string $name): void
    {
        $endpoint = $this->make($name);
        $golden = self::golden()[$name];

        if (!isset($golden['field_map'])) {
            $this->assertNotInstanceOf(MapsObraFields::class, $endpoint);
            return;
        }

        $this->assertInstanceOf(MapsObraFields::class, $endpoint);
        $this->assertSame($golden['field_map'], $endpoint->getFieldMap());
    }

    #[DataProvider('jsonEndpoints')]
    public function test_fixture_carries_every_expected_key(string $name): void
    {
        $keys = self::golden()[$name]['expected_keys'];
        $record = Fixtures::record(self::FIXTURES[$name]);

        $this->assertSame([], array_values(array_diff($keys, array_keys($record))));
    }

    #[DataProvider('jsonEndpoints')]
    public function test_validate_format_accepts_fixture_and_rejects_empty(string $name): void
    {
        $endpoint = $this->make($name);

        $this->assertTrue($endpoint->validateFormat(Fixtures::load(self::FIXTURES[$name])));
        $this->assertFalse($endpoint->validateFormat([]));
    }

    #[DataProvider('jsonEndpoints')]
    public function test_validate_format_rejects_each_missing_key(string $name): void
    {
        $endpoint = $this->make($name);

        foreach (self::golden()[$name]['expected_keys'] as $key) {
            $this->assertFalse(
                $endpoint->validateFormat(Fixtures::withoutKey(self::FIXTURES[$name], $key)),
                "validateFormat accepted a response without [$key]"
            );
        }
    }

    public function test_obras_validate_format_pinned_empty_data_throws(): void
    {
        $this->expectException(DataHandlerException::class);
        $this->make('obras')->validateFormat(['Data' => []]);
    }

    public function test_obras_ssi_validate_format_pinned_empty_list_item_is_rejected(): void
    {
        $this->assertFalse($this->make('obras_ssi')->validateFormat([[]]));
    }

    #[DataProvider('jsonEndpoints')]
    public function test_fetch_sends_expected_request_and_returns_fixture(string $name): void
    {
        $fixture = Fixtures::load(self::FIXTURES[$name]);
        Http::fake(['*' => Http::response($fixture, 200)]);
        $endpoint = $this->make($name);

        $endpoint->configureHttpClient();
        $result = $endpoint->fetchValidateResponse();

        $this->assertEquals($fixture, $result);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($endpoint) {
            return $request->url() === $endpoint->getUrl()
                && strtoupper($request->method()) === strtoupper($endpoint->getMethod())
                && $request->data() == $endpoint->getParams();
        });
    }

    #[DataProvider('jsonEndpoints')]
    public function test_fetch_returns_null_when_response_misses_a_key(string $name): void
    {
        $key = self::golden()[$name]['expected_keys'][0];
        Http::fake(['*' => Http::response(Fixtures::withoutKey(self::FIXTURES[$name], $key), 200)]);
        $endpoint = $this->make($name);

        $endpoint->configureHttpClient();

        $this->assertNull($endpoint->fetchValidateResponse());
    }

    public function test_geobra_queries_layer_0_then_layer_1_and_returns_null_without_features(): void
    {
        Http::fake(['*' => Http::response(['features' => []], 200)]);
        $endpoint = $this->make('geobra');

        $endpoint->configureHttpClient(1, 0, 5);
        $endpoint->changeParams(['where' => 2192666]);

        $this->assertNull($endpoint->fetchValidateResponse());
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/MapServer/0/query') && $r->method() === 'GET');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/MapServer/1/query'));
    }

    public function test_geobra_request_carries_query_params(): void
    {
        Http::fake(['*' => Http::response(['features' => []], 200)]);
        $endpoint = $this->make('geobra');
        $endpoint->configureHttpClient(1, 0, 5);
        $endpoint->changeParams(['where' => 2192666]);

        $endpoint->fetchValidateResponse();

        Http::assertSent(function (Request $r) {
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $query);
            return $query['f'] === 'json'
                && $query['where'] === "UPPER(COD_UNICO) LIKE '%2192666%'"
                && $query['outFields'] === '*'
                && $query['resultRecordCount'] === '1';
        });
    }

    public function test_excel_accepts_only_exact_spreadsheet_content_type(): void
    {
        $type = self::golden()['excel']['expected_keys'][0];
        Http::fake(['*' => Http::response('xlsx-bytes', 200, ['Content-Type' => $type])]);
        $excel = $this->make('excel');
        $excel->configureHttpClient(1, 0, 5);
        $this->assertSame('xlsx-bytes', $excel->fetchValidateResponse());
    }

    public function test_excel_pinned_rejects_full_mime_type_with_application_prefix(): void
    {
        $type = 'application/' . self::golden()['excel']['expected_keys'][0];
        Http::fake(['*' => Http::response('xlsx-bytes', 200, ['Content-Type' => $type])]);
        $excel = $this->make('excel');
        $excel->configureHttpClient(1, 0, 5);

        $this->assertNull($excel->fetchValidateResponse());
    }

    public function test_excel_request_is_post_with_default_params(): void
    {
        Http::fake(['*' => Http::response('x', 200, ['Content-Type' => 'text/html'])]);
        $excel = $this->make('excel');
        $excel->configureHttpClient(1, 0, 5);

        $excel->fetchValidateResponse();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === $excel->getUrl()
            && $r->data() == $excel->getParams());
    }
}
