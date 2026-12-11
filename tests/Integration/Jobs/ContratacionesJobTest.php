<?php

namespace Tests\Integration\Jobs;

use App\Jobs\ProcessContrataciones;
use App\Models\Contrataciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\AssertsReporting;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ContratacionesJobTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting;

    public function test_store_fetches_by_snip_and_saves_contracts(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('contrataciones'), 200)]);
        $this->expectNoCriticalLog();

        (new ProcessContrataciones($obra->id, 294474, 'store'))->handle();

        $this->assertCount(2, Contrataciones::where('obra_id', $obra->id)->firstOrFail()->contrataciones);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/DashboardSeace/traeContrSeaceSSI')
            && $r->data() == ['id' => 294474, 'vers' => 'v2']);
    }

    public function test_update_upserts_and_ignores_obra_id_marker(): void
    {
        $obra = $this->makeObra();
        Contrataciones::create(['obra_id' => $obra->id, 'contrataciones' => [['NUM_CONTRATO' => 'VIEJO']]]);
        Http::fake(['*' => Http::response(Fixtures::load('contrataciones'), 200)]);

        (new ProcessContrataciones($obra->id, '294474', 'UPDATE'))->handle();

        $this->assertSame(1, Contrataciones::where('obra_id', $obra->id)->count());
        $stored = Contrataciones::where('obra_id', $obra->id)->first()->contrataciones;
        $this->assertCount(2, $stored);
        $this->assertSame('CT-001', $stored[0]['NUM_CONTRATO']);
    }

    public function test_invalid_response_is_ignored_silently(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response([], 200)]);
        $this->expectNoCriticalLog();

        (new ProcessContrataciones($obra->id, 294474, 'store'))->handle();

        $this->assertSame(0, Contrataciones::count());
    }

    public function test_unknown_method_is_logged(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('contrataciones'), 200)]);
        $this->expectCriticalLog('Metodo no encontrado');

        (new ProcessContrataciones($obra->id, 294474, 'purge'))->handle();

        $this->assertSame(0, Contrataciones::count());
    }

    public function test_http_failure_is_caught_and_logged(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response('boom', 503)]);
        $this->expectCriticalLog();

        (new ProcessContrataciones($obra->id, 294474, 'store'))->handle();
    }

    public function test_tags(): void
    {
        $this->assertSame(['Process_obra_contrataciones'], (new ProcessContrataciones(1, 1, 'store'))->tags());
    }
}
