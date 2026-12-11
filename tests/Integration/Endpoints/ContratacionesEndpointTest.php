<?php

namespace Tests\Integration\Endpoints;

use App\Exceptions\DataHandlerException;
use App\Models\Contrataciones;
use App\Services\ContratacionesEndpoint;
use App\Services\HttpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ContratacionesEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function endpoint(): ContratacionesEndpoint
    {
        return new ContratacionesEndpoint(new HttpClient());
    }

    public function test_store_requires_obra_id(): void
    {
        $this->expectException(DataHandlerException::class);
        $this->endpoint()->store(Fixtures::load('contrataciones'));
    }

    public function test_store_persists_all_contracts_for_the_obra(): void
    {
        $obra = $this->makeObra();
        $data = Fixtures::load('contrataciones');
        $data['obra_id'] = $obra->id;

        $this->endpoint()->store($data);

        $row = Contrataciones::where('obra_id', $obra->id)->firstOrFail();
        $this->assertCount(2, $row->contrataciones);
        $this->assertSame('CT-001', $row->contrataciones[0]['NUM_CONTRATO']);
        $this->assertSame('SUPERVISORA SAC', $row->contrataciones[1]['NOM_CONTRATISTA']);
        $this->assertEqualsCanonicalizing(
            ['FEC_CONVOCATORIA', 'NUM_CONTRATO', 'DES_PROCESO', 'FEC_SUSCRIPCION', 'NOM_CONTRATISTA', 'URL_CONTRATO', 'MTO_TOTAL'],
            array_keys($row->contrataciones[0])
        );
    }

    public function test_update_creates_then_replaces_single_row_per_obra(): void
    {
        $obra = $this->makeObra();
        $data = Fixtures::load('contrataciones');
        $data['obra_id'] = $obra->id;

        $this->endpoint()->update($obra->id, $data);
        $this->endpoint()->update($obra->id, [Fixtures::record('contrataciones')]);

        $this->assertSame(1, Contrataciones::where('obra_id', $obra->id)->count());
        $this->assertCount(1, Contrataciones::where('obra_id', $obra->id)->first()->contrataciones);
    }

    public function test_update_drops_null_fields_and_empty_items(): void
    {
        $obra = $this->makeObra();
        $item = Fixtures::record('contrataciones');
        $item['URL_CONTRATO'] = null;

        $this->endpoint()->update($obra->id, [$item, ['NUM_CONTRATO' => null]]);

        $stored = Contrataciones::where('obra_id', $obra->id)->firstOrFail()->contrataciones;
        $this->assertCount(1, $stored);
        $this->assertArrayNotHasKey('URL_CONTRATO', $stored[0]);
    }

    public function test_update_with_nothing_to_store_is_noop(): void
    {
        $obra = $this->makeObra();

        $this->endpoint()->update($obra->id, [['NUM_CONTRATO' => null]]);

        $this->assertSame(0, Contrataciones::count());
    }
}
