<?php

namespace Tests\Integration\Endpoints;

use App\Exceptions\DataHandlerException;
use App\Models\Funcion;
use App\Models\Metadata;
use App\Models\Obras;
use App\Services\HttpClient;
use App\Services\ObrasEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ObrasEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function endpoint(): ObrasEndpoint
    {
        return new ObrasEndpoint(new HttpClient());
    }

    public function test_store_creates_one_obra_per_record_with_mapped_columns(): void
    {
        $this->endpoint()->store(Fixtures::load('obras_list'));

        $this->assertSame(2, Obras::count());
        $obra = Obras::where('codigo_unico_inversion', '2192666')->firstOrFail();
        $this->assertSame('294474', $obra->codigo_snip);
        $this->assertSame('MEJORAMIENTO DE LA VIA 1', $obra->nombre_inversion);
        $this->assertSame('ACTIVO', $obra->estado_inversion);
        $this->assertSame('GR', $obra->nivel_gobierno);
        $this->assertSame('INVIERTE', $obra->marco);
        $this->assertSame('GOBIERNO REGIONAL DE LORETO', $obra->entidad);
        $this->assertEquals(12000, $obra->beneficiaros_habitantes);
    }

    public function test_store_resolves_catalog_ids_with_first_or_create(): void
    {
        $this->endpoint()->store(Fixtures::load('obras_list'));

        $this->assertEqualsCanonicalizing(['TRANSPORTE', 'SALUD'], Funcion::pluck('nombre')->all());
        $this->assertSame(
            Funcion::where('nombre', 'TRANSPORTE')->value('id'),
            Obras::where('codigo_unico_inversion', '2192666')->value('funcion_id')
        );
        $this->assertSame(1, \App\Models\Programa::count());
        $this->assertSame(1, \App\Models\Sector::count());
        $this->assertSame(1, \App\Models\Subprograma::count());
    }

    public function test_store_converts_dates_and_year_month(): void
    {
        $this->endpoint()->store(Fixtures::load('obras_list'));
        $obra = Obras::where('codigo_unico_inversion', '2192666')->firstOrFail();

        $this->assertSame('2023-11-14', substr((string) $obra->fecha_registro, 0, 10));
        $this->assertSame('2024-03-09', substr((string) $obra->fecha_viabilidad, 0, 10));
        $this->assertSame('2023-01', $obra->getRawOriginal('año_mes_primer_devengado'));
        $this->assertSame('2024-06', $obra->getRawOriginal('año_mes_ultimo_devengado'));
    }

    public function test_store_pinned_strips_control_and_non_ascii_bytes_from_alternativa(): void
    {
        $data = Fixtures::load('obras_list');
        $data['Data'][0]['Alternativa'] = "Construcci\u{00f3}n\u{0007} de v\u{00ed}a";
        $this->endpoint()->store($data);

        $this->assertSame('Construccin de va', Obras::where('codigo_unico_inversion', '2192666')->value('descripcion_alternativa'));
    }

    public function test_update_refreshes_fields_but_keeps_identity_columns(): void
    {
        $obra = $this->makeObra(['codigo_unico_inversion' => '2192666', 'nombre_inversion' => 'NOMBRE ORIGINAL', 'monto_viable' => 1]);
        $data = Fixtures::load('obras_list');
        $data['Data'] = [$data['Data'][0]];

        $this->endpoint()->update($obra->id, $data);

        $obra->refresh();
        $this->assertSame('NOMBRE ORIGINAL', $obra->nombre_inversion);
        $this->assertSame('2192666', $obra->codigo_unico_inversion);
        $this->assertEqualsWithDelta(1500000.5, $obra->monto_viable, 1.0);
        $this->assertSame('VIABLE', $obra->situacion);
        $this->assertSame('OPMI LORETO', $obra->unidad_opmi);
        $this->assertNull($obra->funcion_id);
    }

    public function test_update_pinned_removes_identity_keys_from_field_map_permanently(): void
    {
        $obra = $this->makeObra();
        $endpoint = $this->endpoint();
        $this->assertArrayHasKey('Funcion', $endpoint->getFieldMap());

        $endpoint->update($obra->id, ['Data' => [Fixtures::record('obras_list')]]);

        foreach (['Funcion', 'Programa', 'Subprograma', 'Sector', 'CodigoUnico', 'Codigo', 'Nombre'] as $key) {
            $this->assertArrayNotHasKey($key, $endpoint->getFieldMap());
        }
        $this->assertCount(35, $endpoint->getFieldMap());
    }

    public function test_is_there_new_data_requires_metadata_row(): void
    {
        $this->expectException(DataHandlerException::class);
        $this->endpoint()->isThereNewData(10, 100, 10);
    }

    public function test_is_there_new_data_returns_false_when_total_rows_unchanged(): void
    {
        Metadata::create(['pages_size' => 1, 'total_rows' => 50, 'total_pages' => 50, 'endpoint_name' => 'obras_endpoint']);

        $this->assertFalse($this->endpoint()->isThereNewData(1, 50, 50));
    }

    public function test_is_there_new_data_returns_difference_and_updates_metadata(): void
    {
        Metadata::create(['pages_size' => 1, 'total_rows' => 50, 'total_pages' => 50, 'endpoint_name' => 'obras_endpoint']);

        $this->assertSame(7, $this->endpoint()->isThereNewData(1, 57, 57));

        $meta = Metadata::where('endpoint_name', 'obras_endpoint')->firstOrFail();
        $this->assertSame(57, $meta->total_rows);
        $this->assertSame(57, $meta->total_pages);
    }
}
