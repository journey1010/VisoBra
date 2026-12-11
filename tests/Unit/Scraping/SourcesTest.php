<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Domain\Source;
use App\Scraping\Domain\Sources;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Sources must reproduce the pre-refactor golden contract exactly. */
class SourcesTest extends TestCase
{
    public static function sources(): array
    {
        return [
            'obras' => ['obras', fn () => Sources::obras()],
            'obras_ssi' => ['obras_ssi', fn () => Sources::obrasSsi()],
            'contrataciones' => ['contrataciones', fn () => Sources::contrataciones()],
            'fotos' => ['fotos', fn () => Sources::fotos()],
            'geobra' => ['geobra', fn () => Sources::geobra()],
            'excel' => ['excel', fn () => Sources::obrasExcel()],
        ];
    }

    private static function golden(): array
    {
        return json_decode(file_get_contents(__DIR__ . '/../../Fixtures/contracts/endpoints.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    #[DataProvider('sources')]
    public function test_matches_golden_contract(string $key, \Closure $factory): void
    {
        /** @var Source $source */
        $source = $factory();
        $golden = self::golden()[$key];

        $this->assertSame($golden['url'], $source->url);
        $this->assertSame($golden['method'], strtolower($source->method));
        $this->assertEquals($golden['params'], $source->params);
        $this->assertSame($golden['expected_keys'], $source->expectedKeys);
        $this->assertSame($golden['field_map'] ?? [], $source->fieldMap);
    }

    public function test_geobra_layer_selects_the_map_server_url(): void
    {
        $this->assertStringEndsWith('/MapServer/0/query', Sources::geobra()->url);
        $this->assertStringEndsWith('/MapServer/1/query', Sources::geobra(1)->url);
    }

    public function test_transport_budgets_match_what_jobs_configured_before(): void
    {
        $this->assertSame([3, 100, 30], [Sources::obras()->retries, Sources::obras()->sleepMs, Sources::obras()->timeoutSec]);
        $this->assertSame([3, 300, 300], [Sources::geobra()->retries, Sources::geobra()->sleepMs, Sources::geobra()->timeoutSec]);
        $this->assertSame([3, 100, 1000], [Sources::obrasExcel()->retries, Sources::obrasExcel()->sleepMs, Sources::obrasExcel()->timeoutSec]);
        $this->assertTrue(Sources::obrasExcel()->binary);
    }
}
