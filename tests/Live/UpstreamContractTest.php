<?php

namespace Tests\Live;

use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Source;
use App\Scraping\Domain\Sources;

class UpstreamContractTest extends LiveTestCase
{

    private function fetch(Source $source, array $params = []): array|string|null
    {
        return app(SourceGateway::class)->fetch($source, $params);
    }

    public function test_obras_list_still_returns_every_expected_key(): void
    {
        $response = $this->fetch(Sources::obras());

        $this->assertNotNull($response, 'MEF consulta avanzada no cumple el contrato: faltan claves de ' . implode(',', Sources::obras()->expectedKeys));
        foreach (['TotalRows', 'PageSize', 'TotalPage'] as $key) {
            $this->assertArrayHasKey($key, $response);
        }
    }

    public function test_ssi_detail_still_returns_every_expected_key(): void
    {
        $this->assertNotNull($this->fetch(Sources::obrasSsi(), ['id' => $this->cui()]), 'MEF SSI no cumple el contrato para el CUI ' . $this->cui());
    }

    public function test_contrataciones_still_returns_every_expected_key(): void
    {
        $this->assertNotNull($this->fetch(Sources::contrataciones(), ['id' => $this->snip()]), 'MEF contrataciones no cumple el contrato para el SNIP ' . $this->snip());
    }

    public function test_fotos_still_returns_every_expected_key(): void
    {
        $this->assertNotNull($this->fetch(Sources::fotos(), ['id' => $this->cui()]), 'MEF fotos no cumple el contrato para el CUI ' . $this->cui());
    }

    public function test_geoinvierte_still_returns_location_attributes(): void
    {
        $where = "UPPER(COD_UNICO) LIKE '%" . $this->cui() . "%'";

        $found = $this->fetch(Sources::geobra(0), ['where' => $where]) ?? $this->fetch(Sources::geobra(1), ['where' => $where]);

        $this->assertNotNull($found, 'Geoinvierte no cumple el contrato para el CUI ' . $this->cui());
    }

    public function test_excel_export_returns_the_content_type_the_source_expects(): void
    {
        $body = $this->fetch(Sources::obrasExcel(), ['dpto' => 0, 'prov' => 0, 'dist' => 0, 'plie' => 16, 'tipo' => 'GR']);

        $this->assertNotNull($body, 'El export Excel no devolvio un content-type esperado: ' . implode(',', Sources::obrasExcel()->expectedKeys));
    }
}
