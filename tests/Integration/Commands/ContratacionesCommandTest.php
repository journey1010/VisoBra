<?php

namespace Tests\Integration\Commands;

use App\Models\Contrataciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\AssertsReporting;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ContratacionesCommandTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting;

    public function test_unknown_snip_reports_missing_obra_without_calling_upstream(): void
    {
        Http::fake();

        $this->artisan('app:contrataciones', ['snip' => '999'])
            ->expectsOutput('No se encontro esta obra')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_updates_contracts_for_obra_with_given_snip(): void
    {
        $obra = $this->makeObra(['codigo_snip' => '294474']);
        Http::fake(['*' => Http::response(Fixtures::load('contrataciones'), 200)]);
        $this->expectNoCriticalLog();

        $this->artisan('app:contrataciones', ['snip' => '294474'])->assertSuccessful();

        $this->assertCount(2, Contrataciones::where('obra_id', $obra->id)->firstOrFail()->contrataciones);
        Http::assertSent(fn ($r) => $r->data() == ['id' => '294474', 'vers' => 'v2']);
    }

    public function test_reports_when_upstream_has_no_contracts(): void
    {
        $this->makeObra(['codigo_snip' => '294474']);
        Http::fake(['*' => Http::response([], 200)]);

        $this->artisan('app:contrataciones', ['snip' => '294474'])
            ->expectsOutput('Esta obra no tiene contrataciones')
            ->assertSuccessful();

        $this->assertSame(0, Contrataciones::count());
    }
}
