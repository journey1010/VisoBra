<?php

namespace Tests\Integration\Endpoints;

use App\Models\Funcion;
use App\Models\Obras;
use App\Services\HttpClient;
use App\Services\ObrasSsiEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ObrasSsiEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    public function test_update_maps_ssi_fields_onto_existing_obra(): void
    {
        $obra = $this->makeObra(['codigo_unico_inversion' => '2192666']);

        (new ObrasSsiEndpoint(new HttpClient()))->update($obra->id, Fixtures::load('obras_ssi'));

        $obra->refresh();
        $this->assertSame('MEJORAMIENTO DE LA VIA 1', $obra->nombre_inversion);
        $this->assertSame('294474', $obra->codigo_snip);
        $this->assertSame('VIABLE', $obra->situacion);
        $this->assertSame('GOBIERNO REGIONAL DE LORETO', $obra->entidad);
        $this->assertSame('UEI LORETO', $obra->unidad_uei);
        $this->assertSame('OPMI LORETO', $obra->unidad_opmi);
        $this->assertSame('2023-01', $obra->getRawOriginal('año_mes_primer_devengado'));
        $this->assertSame('2024-07', $obra->getRawOriginal('año_mes_ultimo_devengado'));
        $this->assertSame(Funcion::where('nombre', 'TRANSPORTE')->value('id'), $obra->funcion_id);
    }

    public function test_update_stamps_updated_at(): void
    {
        $obra = $this->makeObra(['codigo_unico_inversion' => '2192666']);
        $obra->forceFill(['updated_at' => '2000-01-01 00:00:00'])->saveQuietly();

        (new ObrasSsiEndpoint(new HttpClient()))->update($obra->id, Fixtures::load('obras_ssi'));

        $this->assertGreaterThan('2000-01-01', (string) $obra->refresh()->updated_at);
    }

    public function test_store_is_pinned_as_noop(): void
    {
        (new ObrasSsiEndpoint(new HttpClient()))->store(Fixtures::load('obras_ssi'));

        $this->assertSame(0, Obras::count());
    }
}
