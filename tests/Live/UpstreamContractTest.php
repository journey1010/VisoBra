<?php

namespace Tests\Live;

use App\Services\ContratacionesEndpoint;
use App\Services\ExcelEndpoint;
use App\Services\FotoEndpoint;
use App\Services\GeobraEndpoint;
use App\Services\HttpClient;
use App\Services\ObrasEndpoint;
use App\Services\ObrasSsiEndpoint;
use App\Services\SpreedSheetHandler;
use Tests\Support\SeedsData;

class UpstreamContractTest extends LiveTestCase
{
    use SeedsData;

    public function test_obras_list_still_returns_every_expected_key(): void
    {
        $endpoint = new ObrasEndpoint(new HttpClient());
        $endpoint->configureHttpClient(3, 500, 60);

        $response = $endpoint->fetchValidateResponse();

        $this->assertNotNull($response, 'MEF consulta avanzada no cumple el contrato: faltan claves de ' . implode(',', $endpoint->getExpectedKeys()));
        $this->assertArrayHasKey('TotalRows', $response);
        $this->assertArrayHasKey('PageSize', $response);
        $this->assertArrayHasKey('TotalPage', $response);
    }

    public function test_ssi_detail_still_returns_every_expected_key(): void
    {
        $endpoint = new ObrasSsiEndpoint(new HttpClient());
        $endpoint->configureHttpClient(3, 500, 60);
        $endpoint->changeParams(['id' => $this->cui()]);

        $this->assertNotNull($endpoint->fetchValidateResponse(), 'MEF SSI no cumple el contrato para el CUI ' . $this->cui());
    }

    public function test_contrataciones_still_returns_every_expected_key(): void
    {
        $endpoint = new ContratacionesEndpoint(new HttpClient());
        $endpoint->configureHttpClient(3, 500, 60);
        $endpoint->changeParams(['id' => $this->snip()]);

        $this->assertNotNull($endpoint->fetchValidateResponse(), 'MEF contrataciones no cumple el contrato para el SNIP ' . $this->snip());
    }

    public function test_fotos_still_returns_every_expected_key(): void
    {
        $endpoint = new FotoEndpoint(new HttpClient());
        $endpoint->configureHttpClient(3, 500, 60);
        $endpoint->changeParams(['id' => $this->cui()]);

        $this->assertNotNull($endpoint->fetchValidateResponse(), 'MEF fotos no cumple el contrato para el CUI ' . $this->cui());
    }

    public function test_geoinvierte_still_returns_location_attributes(): void
    {
        $this->seedLoreto();
        $endpoint = new GeobraEndpoint(new HttpClient());
        $endpoint->configureHttpClient(3, 500, 60);
        $endpoint->changeParams(['where' => $this->cui()]);

        $this->assertNotNull($endpoint->fetchValidateResponse(), 'Geoinvierte no cumple el contrato para el CUI ' . $this->cui());
    }

    public function test_excel_export_returns_the_content_type_the_endpoint_expects(): void
    {
        $http = new HttpClient();
        $endpoint = new ExcelEndpoint($http, new SpreedSheetHandler());
        $endpoint->configureHttpClient(2, 500, 300);
        $endpoint->changeParams(['dpto' => 0, 'prov' => 0, 'dist' => 0, 'plie' => 16, 'tipo' => 'GR']);

        $body = $endpoint->fetchValidateResponse();

        $this->assertNotNull(
            $body,
            'Content-Type recibido: ' . $http->response?->header('Content-Type') . ' (esperado: ' . $endpoint->getExpectedKeys()[0] . ')'
        );
    }
}
