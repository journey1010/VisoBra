<?php

namespace Tests\Integration\Endpoints;

use App\Models\Contrataciones;
use App\Models\Fotos;
use App\Models\Geobra;
use App\Models\Obras;
use App\Services\GeobraEndpoint;
use App\Services\HttpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class GeobraEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function endpoint(): GeobraEndpoint
    {
        return new GeobraEndpoint(new HttpClient());
    }

    private function payload(int $obraId, array $attributes = []): array
    {
        $data = Fixtures::load('geobra');
        $data['features'][0]['attributes'] = array_merge($data['features'][0]['attributes'], $attributes);
        $data['obras_id'] = $obraId;

        return $data;
    }

    public function test_validate_format_accepts_known_department(): void
    {
        $this->seedLoreto();
        $obra = $this->makeObra();

        $this->assertTrue($this->endpoint()->validateFormat($this->payload($obra->id)));
        $this->assertSame(1, Obras::count());
    }

    public function test_validate_format_rejects_empty_features_and_missing_keys(): void
    {
        $this->seedLoreto();
        $obra = $this->makeObra();
        $endpoint = $this->endpoint();

        $this->assertFalse($endpoint->validateFormat(['features' => []]));
        foreach ($endpoint->getExpectedKeys() as $key) {
            $data = $this->payload($obra->id);
            unset($data['features'][0]['attributes'][$key]);
            $this->assertFalse($endpoint->validateFormat($data), "accepted payload without [$key]");
        }
        $this->assertSame(1, Obras::count());
    }

    public function test_validate_format_pinned_deletes_obra_and_children_when_department_is_unknown(): void
    {
        $this->seedLoreto();
        $obra = $this->makeObra();
        Fotos::create(['obra_id' => $obra->id, 'files_path' => [['x']]]);
        Contrataciones::create(['obra_id' => $obra->id, 'contrataciones' => [['NUM_CONTRATO' => '1']]]);

        $result = $this->endpoint()->validateFormat($this->payload($obra->id, ['DEPARTAMEN' => 'NOEXISTE']));

        $this->assertFalse($result);
        $this->assertSame(0, Obras::count());
        $this->assertSame(0, Fotos::count());
        $this->assertSame(0, Contrataciones::count());
    }

    public function test_store_persists_location_with_smaller_coordinate_first(): void
    {
        $obra = $this->makeObra();

        $this->endpoint()->store($this->payload($obra->id));

        $geo = Geobra::where('obras_id', $obra->id)->firstOrFail();
        $this->assertSame('MAYNAS', $geo->provincia);
        $this->assertSame('IQUITOS', $geo->distrito);
        $this->assertSame('LORETO', $geo->departamento);
        $point = DB::selectOne('SELECT ST_X(coordenadas) AS x, ST_Y(coordenadas) AS y FROM geo_obra WHERE obras_id = ?', [$obra->id]);
        $this->assertEqualsWithDelta(-73.25, $point->x, 0.0001);
        $this->assertEqualsWithDelta(-3.75, $point->y, 0.0001);
    }

    public function test_store_orders_swapped_coordinates(): void
    {
        $obra = $this->makeObra();

        $this->endpoint()->store($this->payload($obra->id, ['X' => -3.75, 'Y' => -73.25]));

        $point = DB::selectOne('SELECT ST_X(coordenadas) AS x, ST_Y(coordenadas) AS y FROM geo_obra WHERE obras_id = ?', [$obra->id]);
        $this->assertEqualsWithDelta(-73.25, $point->x, 0.0001);
        $this->assertEqualsWithDelta(-3.75, $point->y, 0.0001);
    }

    public function test_store_does_not_duplicate_existing_location(): void
    {
        $obra = $this->makeObra();
        $endpoint = $this->endpoint();

        $endpoint->store($this->payload($obra->id));
        $endpoint->store($this->payload($obra->id, ['PROVINCIA' => 'OTRA']));

        $this->assertSame(1, Geobra::where('obras_id', $obra->id)->count());
        $this->assertSame('MAYNAS', Geobra::where('obras_id', $obra->id)->value('provincia'));
    }

    public function test_update_is_pinned_as_noop(): void
    {
        $obra = $this->makeObra();

        $this->assertNull($this->endpoint()->update($obra->id, $this->payload($obra->id)));
        $this->assertSame(0, Geobra::count());
    }
}
