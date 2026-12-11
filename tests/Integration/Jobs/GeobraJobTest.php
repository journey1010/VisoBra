<?php

namespace Tests\Integration\Jobs;

use App\Jobs\FixUbication;
use App\Jobs\ProcessGeobra;
use App\Models\Geobra;
use App\Models\Obras;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\AssertsReporting;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class GeobraJobTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting;

    public function test_stores_location_for_obra(): void
    {
        $this->seedLoreto();
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('geobra'), 200)]);
        $this->expectNoCriticalLog();

        (new ProcessGeobra($obra->id, 2192666))->handle();

        $geo = Geobra::where('obras_id', $obra->id)->firstOrFail();
        $this->assertSame('IQUITOS', $geo->distrito);
        Http::assertSent(function (Request $r) {
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);
            return $r->method() === 'GET' && $q['where'] === "UPPER(COD_UNICO) LIKE '%2192666%'";
        });
    }

    public function test_logs_when_geoinvierte_has_no_features(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(['features' => []], 200)]);
        $this->expectCriticalLog('Fallo al obtener datos');

        (new ProcessGeobra($obra->id, 2192666))->handle();

        $this->assertSame(0, Geobra::count());
        $this->assertSame(1, Obras::count());
    }

    public function test_unknown_department_pinned_is_logged_as_validation_failure_and_obra_is_kept(): void
    {
        $this->seedLoreto();
        $obra = $this->makeObra();
        $payload = Fixtures::load('geobra');
        $payload['features'][0]['attributes']['DEPARTAMEN'] = 'NOEXISTE';
        Http::fake(['*' => Http::response($payload, 200)]);
        $this->expectCriticalLog('Fallo en validacion de datos en geobraendpoint');

        (new ProcessGeobra($obra->id, 2192666))->handle();

        $this->assertSame(1, Obras::count());
        $this->assertSame(0, Geobra::count());
    }

    public function test_tags(): void
    {
        $this->assertSame(['Process_geobra'], (new ProcessGeobra(1, 1))->tags());
    }

    public function test_fix_ubication_swaps_points_whose_x_is_greater_than_y(): void
    {
        $swapped = $this->makeObra();
        $correct = $this->makeObra();
        $this->makeGeo($swapped->id, coords: [-3.75, -73.25]);
        $this->makeGeo($correct->id, coords: [-73.25, -3.75]);

        (new FixUbication())->handle();

        foreach ([$swapped, $correct] as $obra) {
            $p = DB::selectOne('SELECT ST_X(coordenadas) x, ST_Y(coordenadas) y FROM geo_obra WHERE obras_id = ?', [$obra->id]);
            $this->assertEqualsWithDelta(-73.25, $p->x, 0.0001);
            $this->assertEqualsWithDelta(-3.75, $p->y, 0.0001);
        }
    }
}
