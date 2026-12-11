<?php

namespace Tests\Feature\Api;

use App\Scraping\Application\Port\ObraRepository;
use App\Services\TerritoryCenters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\SeedsData;
use Tests\TestCase;

class TerritoryCentersApiTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function province(string $query = 'estado=TODO'): array
    {
        return $this->getJson("/api/obras/search/totales?provincia=1&$query")->assertOk()->json('items.0');
    }

    public function test_province_center_is_the_mean_of_its_obras_points(): void
    {
        $this->seedPortfolio();

        $item = $this->province();

        $this->assertEqualsWithDelta(-73.225, $item['lon'], 0.0001);
        $this->assertEqualsWithDelta(-3.725, $item['lat'], 0.0001);
        $this->assertSame(['provincia', 'lon', 'lat', 'total_items'], array_keys($item));
    }

    public function test_district_center_is_the_mean_of_the_points_in_that_district(): void
    {
        $this->seedPortfolio();

        $items = collect($this->getJson('/api/obras/search/totales?distrito=1&estado=TODO')->assertOk()->json('items'))->keyBy('distrito');

        $this->assertEqualsWithDelta(-73.25, $items['IQUITOS']['lon'], 0.0001);
        $this->assertEqualsWithDelta(-3.70, $items['PUNCHANA']['lat'], 0.0001);
    }

    public function test_the_center_does_not_depend_on_the_report_filters(): void
    {
        $this->seedPortfolio();

        $active = $this->province('estado=ACTIVO');
        $all = $this->province('estado=TODO');

        $this->assertSame('1', (string) $active['total_items']);
        $this->assertSame('2', (string) $all['total_items']);
        $this->assertSame([$all['lon'], $all['lat']], [$active['lon'], $active['lat']]);
    }

    public function test_the_calculation_is_cached_between_requests(): void
    {
        $this->seedPortfolio();
        $this->province();
        $this->assertTrue(Cache::has('territory_centers:provincia'));

        $queries = [];
        DB::listen(function ($q) use (&$queries) {
            if (str_contains($q->sql, 'AVG(')) {
                $queries[] = $q->sql;
            }
        });
        $this->province('estado=ACTIVO');
        $this->province('estado=CERRADO');

        $this->assertSame([], $queries, 'centers were recomputed instead of read from cache');
    }

    public function test_storing_a_location_drops_the_cache_so_the_center_moves(): void
    {
        [, , $c] = $this->seedPortfolio();
        $before = $this->province();

        app(ObraRepository::class)->saveLocation($c->id, 'LORETO', 'MAYNAS', 'IQUITOS', [-70.0, -1.0]);

        $this->assertFalse(Cache::has('territory_centers:provincia'));
        $after = $this->province();
        $this->assertNotEquals($before['lon'], $after['lon']);
        $this->assertEqualsWithDelta((-73.25 - 73.20 - 70.0) / 3, $after['lon'], 0.0001);
    }

    public function test_correcting_swapped_coordinates_drops_the_cache(): void
    {
        $this->seedPortfolio();
        $this->province();

        app(ObraRepository::class)->correctSwappedCoordinates();

        $this->assertFalse(Cache::has('territory_centers:provincia'));
        $this->assertFalse(Cache::has('territory_centers:distrito'));
    }

    public function test_a_territory_without_stored_center_reports_nulls_instead_of_failing(): void
    {
        $rows = collect([(object) ['provincia' => 'DESCONOCIDA', 'total_items' => 3]]);

        $result = app(TerritoryCenters::class)->attach($rows, TerritoryCenters::PROVINCIA)->first();

        $this->assertNull($result->lon);
        $this->assertNull($result->lat);
        $this->assertSame(3, $result->total_items);
    }
}
