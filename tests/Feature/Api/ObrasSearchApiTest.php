<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ObrasSearchApiTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    public function test_lists_obras_paginated_ordered_by_last_devengado_desc(): void
    {
        [$a, $b, $c] = $this->seedPortfolio();

        $response = $this->getJson('/api/obras/search')->assertOk();

        $response->assertJsonPath('total_items', 3);
        $this->assertSame([$a->id, $c->id, $b->id], array_column($response->json('items'), 'id'));
        $response->assertJsonStructure(['items' => [['id', 'codigoUnicoInversion', 'codigo_snip', 'nombreInversion', 'estadoInversion',
            'montoViable', 'funcion', 'subprograma', 'programa', 'sector', 'provincia', 'distrito', 'haveLocation', 'relevancia']], 'total_items']);
    }

    public function test_item_shape_and_location_flag(): void
    {
        [$a, , $c] = $this->seedPortfolio();

        $items = collect($this->getJson('/api/obras/search')->json('items'))->keyBy('id');

        $this->assertSame('SALUD', $items[$a->id]['funcion']);
        $this->assertSame('SECTOR UNO', $items[$a->id]['sector']);
        $this->assertSame('MAYNAS', $items[$a->id]['provincia']);
        $this->assertEquals(1, $items[$a->id]['haveLocation']);
        $this->assertEquals(0, $items[$c->id]['haveLocation']);
        $this->assertNull($items[$c->id]['provincia']);
    }

    public function test_paginates_with_page_and_items_per_page(): void
    {
        $this->seedPortfolio();

        $response = $this->getJson('/api/obras/search?page=2&itemsPerPage=2')->assertOk();

        $response->assertJsonPath('total_items', 3);
        $this->assertCount(1, $response->json('items'));
    }

    public function test_filters(): void
    {
        $this->seedPortfolio();

        $this->assertSame(['111'], array_column($this->getJson('/api/obras/search?codeUnique=111')->json('items'), 'codigoUnicoInversion'));
        $this->assertSame(['22'], array_column($this->getJson('/api/obras/search?snip=22')->json('items'), 'codigo_snip'));
        $this->getJson('/api/obras/search?estadoInversion=ACTIVO')->assertJsonPath('total_items', 2);
        $this->getJson('/api/obras/search?nivelGobierno=GL')->assertJsonPath('total_items', 1);
        $this->getJson('/api/obras/search?funcion=SAL')->assertJsonPath('total_items', 1);
        $this->getJson('/api/obras/search?sector=UNO')->assertJsonPath('total_items', 1);
        $this->getJson('/api/obras/search?provincia=MAYNAS')->assertJsonPath('total_items', 2);
        $this->getJson('/api/obras/search?distrito=PUNCHANA')->assertJsonPath('total_items', 1);
        $this->getJson('/api/obras/search?estadoInversion=ACTIVO&nivelGobierno=GN')->assertJsonPath('total_items', 1);
    }

    public function test_returns_404_without_results(): void
    {
        $this->seedPortfolio();

        $this->getJson('/api/obras/search?codeUnique=999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se encontraron resultados']);
    }

    public function test_validation_errors_return_422_with_first_message(): void
    {
        $this->getJson('/api/obras/search?nivelGobierno=XX')
            ->assertStatus(422)
            ->assertExactJson(['message' => 'Nivel de gobierno no existe']);

        $this->getJson('/api/obras/search?codeUnique=abc')->assertStatus(422)->assertJsonStructure(['message']);
        $this->getJson('/api/obras/search?page=abc')->assertStatus(422);
        $this->getJson('/api/obras/search?nombreObra=' . str_repeat('a', 401))
            ->assertStatus(422)
            ->assertExactJson(['message' => 'Has superado el limite de 400 caracteres permitidos por el proyecto de inversión']);
    }

    public function test_search_by_id_returns_full_detail_with_decoded_json_columns(): void
    {
        [$a] = $this->seedPortfolio();

        $response = $this->getJson("/api/obras/search/by?idObra={$a->id}&onlyLocation=0")->assertOk();

        $response->assertJsonPath('id', $a->id)
            ->assertJsonPath('codigoUnicoInversion', '111')
            ->assertJsonPath('provincia', 'MAYNAS')
            ->assertJsonPath('distrito', 'IQUITOS')
            ->assertJsonPath('contrataciones.0.NUM_CONTRATO', 'CT-001')
            ->assertJsonPath('fotos.0.0', 'https://example.test/a1.jpg');
        $this->assertEqualsWithDelta(-73.25, $response->json('longitud'), 0.0001);
        $this->assertEqualsWithDelta(-3.75, $response->json('latitud'), 0.0001);
        $response->assertJsonStructure(['unidadOpmi', 'responsableUei', 'fechaRegistro', 'costoActualizado', 'registroCierre']);
    }

    public function test_search_by_id_only_location_returns_minimal_payload(): void
    {
        [$a] = $this->seedPortfolio();

        $response = $this->getJson("/api/obras/search/by?idObra={$a->id}&onlyLocation=1")->assertOk();

        $this->assertEqualsCanonicalizing(
            ['id', 'codigoUnicoInversion', 'codigo_snip', 'nombre_inversion', 'provincia', 'distrito', 'longitud', 'latitud'],
            array_keys($response->json())
        );
    }

    public function test_search_by_id_404_and_422(): void
    {
        $this->seedPortfolio();

        $this->getJson('/api/obras/search/by?idObra=99999&onlyLocation=0')
            ->assertNotFound()->assertExactJson(['message' => 'No se encontraron resultados']);
        $this->getJson('/api/obras/search/by?onlyLocation=0')->assertStatus(422);
        $this->getJson('/api/obras/search/by?idObra=1')->assertStatus(422);
    }

    public function test_report_downloads_xlsx_with_matching_rows(): void
    {
        $this->seedPortfolio();

        $response = $this->get('/api/report/filter?estadoInversion=ACTIVO')->assertOk();

        $file = $response->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', file_get_contents($file));
        $this->assertStringContainsString('report-', $response->headers->get('Content-Disposition'));
        $rows = \Spatie\SimpleExcel\SimpleExcelReader::create($file, 'xlsx')->getRows()->toArray();
        $this->assertCount(2, $rows);
        @unlink($file);
    }

    public function test_report_404_without_results(): void
    {
        $this->seedPortfolio();

        $this->getJson('/api/report/filter?codeUnique=999')->assertNotFound()->assertExactJson(['message' => 'Sin resultados']);
    }
}
