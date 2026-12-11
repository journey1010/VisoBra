<?php

namespace Tests\Integration\Jobs;

use App\Jobs\ProcessObrasSSI;
use App\Jobs\ProcessUpdateObra;
use App\Models\Obras;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\AssertsReporting;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ObraJobsTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting;

    public function test_ssi_job_updates_obra_from_ssi_endpoint(): void
    {
        $obra = $this->makeObra(['codigo_unico_inversion' => '2192666']);
        Http::fake(['*' => Http::response(Fixtures::load('obras_ssi'), 200)]);
        $this->expectNoCriticalLog();

        ProcessObrasSSI::dispatchSync($obra->id, 2192666);

        $this->assertSame('VIABLE', $obra->refresh()->situacion);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/Dashboard/traeDetInvSSI')
            && $r->data() == ['id' => 2192666, 'tipo' => 'SIAF']);
    }

    public function test_ssi_job_logs_when_response_is_invalid(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response([], 200)]);
        $this->expectCriticalLog('Error al obtener datos');

        ProcessObrasSSI::dispatchSync($obra->id, 2192666);
    }

    public function test_update_obra_job_searches_by_name_and_updates(): void
    {
        $obra = $this->makeObra(['nombre_inversion' => 'MEJORAMIENTO DE LA VIA 1']);
        Http::fake(['*' => Http::response(Fixtures::load('obras_list'), 200)]);
        $this->expectNoCriticalLog();

        ProcessUpdateObra::dispatchSync($obra->id, 'MEJORAMIENTO DE LA VIA 1');

        $this->assertSame('VIABLE', $obra->refresh()->situacion);
        $this->assertSame('MEJORAMIENTO DE LA VIA 1', $obra->nombre_inversion);
        Http::assertSent(fn (Request $r) => $r->data()['cboNom'] === 5
            && $r->data()['txtNom'] === 'MEJORAMIENTO DE LA VIA 1');
    }

    public function test_update_obra_job_logs_when_response_is_invalid(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response([], 200)]);
        $this->expectCriticalLog('Error al obtener datos');

        ProcessUpdateObra::dispatchSync($obra->id, 'X');
    }

    public function test_update_obra_job_pinned_logs_http_failures_because_retries_raise_request_exception(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response('boom', 500)]);
        $this->expectCriticalLog();

        ProcessUpdateObra::dispatchSync($obra->id, 'X');
    }

    public function test_update_obra_job_tags(): void
    {
        $this->assertSame(['Process_obra_update'], (new ProcessUpdateObra(1, 'x'))->tags());
    }
}
