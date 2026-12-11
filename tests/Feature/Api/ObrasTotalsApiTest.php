<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ObrasTotalsApiTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    public function test_totals_by_province(): void
    {
        $this->seedPortfolio();

        $response = $this->getJson('/api/obras/search/totales?provincia=1&estado=TODO')->assertOk();

        $response->assertJsonPath('totals', 2)
            ->assertJsonPath('items.0.provincia', 'MAYNAS')
            ->assertJsonPath('items.0.total_items', '2')  // pinned: DECIMAL comes back as string
            ->assertJsonStructure(['items' => [['provincia', 'lon', 'lat', 'total_items']], 'totals']);
    }

    public function test_totals_by_province_filtered_by_state_and_government_level(): void
    {
        $this->seedPortfolio();

        $this->getJson('/api/obras/search/totales?provincia=1&estado=ACTIVO')->assertJsonPath('totals', 1);
        $this->getJson('/api/obras/search/totales?provincia=1&estado=CERRADO')->assertJsonPath('totals', 1);
        $this->getJson('/api/obras/search/totales?provincia=1&estado=TODO&nivelGobierno=GR')->assertJsonPath('totals', 1);
    }

    public function test_totals_by_district(): void
    {
        $this->seedPortfolio();

        $response = $this->getJson('/api/obras/search/totales?distrito=1&estado=TODO')->assertOk();

        $response->assertJsonPath('totals', 2);
        $this->assertEqualsCanonicalizing(['IQUITOS', 'PUNCHANA'], array_column($response->json('items'), 'distrito'));
    }

    public function test_more_than_one_scope_flag_returns_overall_count(): void
    {
        $this->seedPortfolio();

        $this->getJson('/api/obras/search/totales?provincia=1&distrito=1&estado=TODO')
            ->assertOk()
            ->assertExactJson([['cantidad' => 2]]);
        $this->getJson('/api/obras/search/totales?provincia=1&distrito=1&estado=ACTIVO')
            ->assertExactJson([['cantidad' => 1]]);
    }

    public function test_pinned_no_scope_flag_fails_with_500(): void
    {
        $this->getJson('/api/obras/search/totales?estado=TODO')
            ->assertStatus(500)
            ->assertExactJson(['message' => 'Estamos experimentando problemas temporales.']);
    }

    public function test_validation(): void
    {
        $this->getJson('/api/obras/search/totales?provincia=1')->assertStatus(422);
        $this->getJson('/api/obras/search/totales?provincia=1&estado=XX')
            ->assertStatus(422)->assertExactJson(['message' => 'Solo se aceptan: ACTIVO, CERRADO']);
        $this->getJson('/api/obras/search/totales?provincia=1&estado=TODO&nivelGobierno=ZZ')->assertStatus(422);
    }

    public function test_filter_totals_by_status_function_and_sector(): void
    {
        $this->seedPortfolio();

        $response = $this->getJson('/api/obras/filters/totales?estadoInversion=1')->assertOk();
        $byState = collect($response->json('estado_inversion'))->pluck('cantidad', 'estadoInversion');
        $this->assertEquals(['ACTIVO' => 2, 'CERRADO' => 1], $byState->all());

        $byFunction = collect($this->getJson('/api/obras/filters/totales?funcion=1')->json('funcion'))->pluck('cantidad', 'funcion');
        $this->assertEquals(1, $byFunction['SALUD']);
        $this->assertEquals(1, $byFunction['EDUCACION']);

        $bySector = collect($this->getJson('/api/obras/filters/totales?sector=1')->json('sector'))->pluck('cantidad', 'funcion');
        $this->assertEquals(1, $bySector['SECTOR UNO']);
    }

    public function test_filter_totals_without_flags_returns_empty_list(): void
    {
        $this->getJson('/api/obras/filters/totales')->assertOk()->assertExactJson([]);
    }

    public function test_filter_totals_validates_booleans(): void
    {
        $this->getJson('/api/obras/filters/totales?funcion=abc')->assertStatus(422);
    }
}
