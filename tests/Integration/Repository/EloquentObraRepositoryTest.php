<?php

namespace Tests\Integration\Repository;

use App\Models\Contrataciones;
use App\Models\Funcion;
use App\Models\Fotos;
use App\Models\Obras;
use App\Models\Sector;
use App\Scraping\Domain\Mapping\ObraFieldMapper;
use App\Scraping\Domain\Sources;
use Tests\Support\Fixtures;
use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsData;
use Tests\TestCase;

class EloquentObraRepositoryTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function repo(): ObraRepository
    {
        return app(ObraRepository::class);
    }

    public function test_queries(): void
    {
        $a = $this->makeObra(['codigo_snip' => '10', 'codigo_unico_inversion' => '111']);
        $b = $this->makeObra(['codigo_snip' => null, 'codigo_unico_inversion' => '222']);
        $this->makeObra(['codigo_snip' => '30', 'codigo_unico_inversion' => '333', 'estado_inversion' => 'CERRADO']);
        $this->makeObra(['codigo_snip' => '40', 'codigo_unico_inversion' => null]);

        $this->assertSame($a->id, $this->repo()->findIdBySnip('10'));
        $this->assertSame($a->id, $this->repo()->findIdBySnip(10));
        $this->assertNull($this->repo()->findIdBySnip('999'));
        $this->assertSame(['10', '30', '40'], array_column($this->repo()->idsWithSnip(), 'snip'));
        $this->assertSame([['id' => $a->id, 'cui' => '111'], ['id' => $b->id, 'cui' => '222']], $this->repo()->activeIdsWithCui());
    }

    public function test_store_contrataciones_persists_the_list(): void
    {
        $obra = $this->makeObra();

        $this->repo()->storeContrataciones($obra->id, [['NUM_CONTRATO' => 'A'], ['NUM_CONTRATO' => 'B']]);

        $this->assertSame('B', Contrataciones::where('obra_id', $obra->id)->firstOrFail()->contrataciones[1]['NUM_CONTRATO']);
    }

    public function test_update_contrataciones_upserts_one_row_and_ignores_empty_lists(): void
    {
        $obra = $this->makeObra();

        $this->repo()->updateContrataciones($obra->id, []);
        $this->assertSame(0, Contrataciones::count());

        $this->repo()->updateContrataciones($obra->id, [['NUM_CONTRATO' => 'A'], ['NUM_CONTRATO' => 'B']]);
        $this->repo()->updateContrataciones($obra->id, [['NUM_CONTRATO' => 'C']]);

        $this->assertSame(1, Contrataciones::where('obra_id', $obra->id)->count());
        $this->assertSame([['NUM_CONTRATO' => 'C']], Contrataciones::where('obra_id', $obra->id)->first()->contrataciones);
    }

    public function test_store_fotos_skips_empty_and_persists_groups(): void
    {
        $obra = $this->makeObra();

        $this->repo()->storeFotos($obra->id, []);
        $this->assertSame(0, Fotos::count());

        $this->repo()->storeFotos($obra->id, [['https://example.test/1.jpg']]);
        $this->assertSame([['https://example.test/1.jpg']], Fotos::where('obra_id', $obra->id)->firstOrFail()->files_path);
    }

    public function test_update_fotos_overwrites_existing_even_with_none_and_creates_only_when_there_are_photos(): void
    {
        $obra = $this->makeObra();

        $this->repo()->updateFotos($obra->id, []);
        $this->assertSame(0, Fotos::count());

        $this->repo()->updateFotos($obra->id, [['https://example.test/1.jpg']]);
        $this->repo()->updateFotos($obra->id, [['https://example.test/2.jpg']]);
        $this->assertSame(1, Fotos::where('obra_id', $obra->id)->count());
        $this->assertSame([['https://example.test/2.jpg']], Fotos::where('obra_id', $obra->id)->first()->files_path);

        $this->repo()->updateFotos($obra->id, []);
        $this->assertSame([], Fotos::where('obra_id', $obra->id)->first()->files_path);
    }

    private function mapped(int $record = 0, array $skip = []): array
    {
        return ObraFieldMapper::map(Sources::obras(), Fixtures::load('obras_list')['Data'][$record], $skip);
    }

    public function test_create_obras_resolves_catalogs_once_and_converts_dates(): void
    {
        $ids = $this->repo()->createObras([$this->mapped(0), $this->mapped(1)]);

        $this->assertCount(2, $ids);
        $obra = Obras::findOrFail($ids[0]);
        $this->assertSame('2192666', $obra->codigo_unico_inversion);
        $this->assertSame(Funcion::where('nombre', 'TRANSPORTE')->value('id'), $obra->funcion_id);
        $this->assertSame(1, Sector::count());
        $this->assertSame('2023-11-14', substr((string) $obra->fecha_registro, 0, 10));
        $this->assertSame('2023-01', $obra->getRawOriginal('año_mes_primer_devengado'));
    }

    public function test_create_obras_keeps_accents_in_the_alternative_description(): void
    {
        $mapped = $this->mapped(0);
        $mapped['columns']['descripcion_alternativa'] = "Construcci\u{00f3}n\u{0007} de v\u{00ed}a";

        [$id] = $this->repo()->createObras([$mapped]);

        $this->assertSame('Construcción de vía', Obras::findOrFail($id)->descripcion_alternativa);
    }

    public function test_a_null_catalog_name_leaves_the_catalog_column_null(): void
    {
        $mapped = $this->mapped(0);
        $mapped['catalogs']['sector_id'] = null;

        [$id] = $this->repo()->createObras([$mapped]);

        $this->assertNull(Obras::findOrFail($id)->sector_id);
        $this->assertSame(0, Sector::count());
    }

    public function test_refresh_obra_updates_columns_and_stamps_updated_at_without_touching_skipped_identity(): void
    {
        $obra = $this->makeObra(['nombre_inversion' => 'ORIGINAL', 'monto_viable' => 1]);
        $obra->forceFill(['updated_at' => '2000-01-01 00:00:00'])->saveQuietly();

        $this->repo()->refreshObra($obra->id, $this->mapped(0, ObraFieldMapper::IDENTITY_KEYS));

        $obra->refresh();
        $this->assertSame('ORIGINAL', $obra->nombre_inversion);
        $this->assertSame('VIABLE', $obra->situacion);
        $this->assertNull($obra->funcion_id);
        $this->assertGreaterThan('2000-01-01', (string) $obra->updated_at);
    }

    public function test_refresh_obra_fails_for_a_deleted_obra(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repo()->refreshObra(999999, $this->mapped(0));
    }

    public function test_refresh_listings(): void
    {
        $active = $this->makeObra(['codigo_unico_inversion' => '111', 'nombre_inversion' => 'A']);
        $unknown = $this->makeObra(['codigo_unico_inversion' => '222', 'estado_inversion' => null, 'nombre_inversion' => null]);
        $this->makeObra(['codigo_unico_inversion' => '333', 'estado_inversion' => 'CERRADO']);
        $this->makeObra(['codigo_unico_inversion' => null]);

        $this->assertSame(
            [['id' => $active->id, 'cui' => '111'], ['id' => $unknown->id, 'cui' => '222']],
            $this->repo()->idsForSsiRefresh()
        );
        $this->assertSame(
            [['id' => $active->id, 'name' => 'A']],
            array_slice($this->repo()->activeIdsWithName(), 0, 1)
        );
        $this->assertNotContains($unknown->id, array_column($this->repo()->activeIdsWithName(), 'id'));
    }

    public function test_create_missing_inserts_only_unknown_cuis(): void
    {
        $this->makeObra(['codigo_unico_inversion' => '111', 'nivel_gobierno' => 'GL']);

        $this->repo()->createMissing([['cui' => '111', 'nivel' => 'GR'], ['cui' => '222', 'nivel' => 'GN']]);

        $this->assertSame(2, Obras::count());
        $this->assertSame('GL', Obras::where('codigo_unico_inversion', '111')->value('nivel_gobierno'));
        $this->assertSame('GN', Obras::where('codigo_unico_inversion', '222')->value('nivel_gobierno'));
    }

    public function test_known_department_lookup_is_a_case_insensitive_contains_match(): void
    {
        $this->seedLoreto();

        $this->assertTrue($this->repo()->knowsDepartment('LORETO'));
        $this->assertTrue($this->repo()->knowsDepartment('lore'));
        $this->assertFalse($this->repo()->knowsDepartment('NOEXISTE'));
    }

    public function test_save_location_stores_the_point_and_never_overwrites(): void
    {
        $obra = $this->makeObra();

        $this->repo()->saveLocation($obra->id, 'LORETO', 'MAYNAS', 'IQUITOS', [-73.25, -3.75]);
        $this->repo()->saveLocation($obra->id, 'LORETO', 'OTRA', 'OTRO', [-1.0, -2.0]);

        $row = \Illuminate\Support\Facades\DB::selectOne('SELECT provincia, ST_X(coordenadas) x, ST_Y(coordenadas) y FROM geo_obra WHERE obras_id = ?', [$obra->id]);
        $this->assertSame('MAYNAS', $row->provincia);
        $this->assertEqualsWithDelta(-73.25, $row->x, 0.0001);
        $this->assertEqualsWithDelta(-3.75, $row->y, 0.0001);
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('geo_obra')->where('obras_id', $obra->id)->count());
    }

    public function test_ids_without_location(): void
    {
        $without = $this->makeObra(['codigo_unico_inversion' => '111']);
        $with = $this->makeObra(['codigo_unico_inversion' => '222']);
        $this->makeObra(['codigo_unico_inversion' => null]);
        $this->makeGeo($with->id);

        $this->assertSame([['id' => $without->id, 'cui' => '111']], $this->repo()->idsWithoutLocation());
    }
}
