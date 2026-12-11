<?php

namespace Tests\Integration\Jobs;

use App\Jobs\FixUbication;
use App\Jobs\ProccessFotos;
use App\Jobs\ProcessContrataciones;
use App\Jobs\ProcessFromExcel;
use App\Jobs\ProcessGeobra;
use App\Jobs\ProcessObrasSSI;
use App\Jobs\ProcessUpdateObra;
use App\Models\Contrataciones;
use App\Models\Fotos;
use App\Models\Geobra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\Support\Xlsx;
use Tests\TestCase;

/**
 * Jobs already sitting in Redis were serialized before the hexagonal refactor.
 * These payloads reproduce that property layout (class, visibility, names) by hand.
 */
class QueuePayloadCompatibilityTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    /** @param array<string, array{0: 'public'|'protected'|'private', 1: mixed}> $props */
    private function legacyPayload(string $class, array $props): object
    {
        $serialized = 'O:' . strlen($class) . ':"' . $class . '":' . count($props) . ':{';
        foreach ($props as $name => [$visibility, $value]) {
            $key = match ($visibility) {
                'public' => $name,
                'protected' => "\0*\0$name",
                'private' => "\0$class\0$name",
            };
            $serialized .= 's:' . strlen($key) . ':"' . $key . '";' . serialize($value);
        }

        return unserialize($serialized . '}');
    }

    public function test_fotos_payload(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('fotos'), 200)]);

        Bus::dispatchSync($this->legacyPayload(ProccessFotos::class, [
            'id' => ['private', $obra->id], 'codigoInversion' => ['private', 2192666], 'method' => ['private', 'store'],
        ]));

        $this->assertSame(1, Fotos::where('obra_id', $obra->id)->count());
    }

    public function test_contrataciones_payload(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('contrataciones'), 200)]);

        Bus::dispatchSync($this->legacyPayload(ProcessContrataciones::class, [
            'id' => ['public', $obra->id], 'codigoSnip' => ['public', 294474], 'method' => ['public', 'update'],
        ]));

        $this->assertSame(1, Contrataciones::where('obra_id', $obra->id)->count());
    }

    public function test_geobra_payload(): void
    {
        $this->seedLoreto();
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('geobra'), 200)]);

        Bus::dispatchSync($this->legacyPayload(ProcessGeobra::class, [
            'id' => ['protected', $obra->id], 'codeUnique' => ['protected', 2192666],
        ]));

        $this->assertSame(1, Geobra::where('obras_id', $obra->id)->count());
    }

    public function test_ssi_and_update_obra_payloads(): void
    {
        $obra = $this->makeObra(['nombre_inversion' => 'MEJORAMIENTO DE LA VIA 1']);
        Http::fake(['*traeDetInvSSI' => Http::response(Fixtures::load('obras_ssi'), 200), '*' => Http::response(Fixtures::load('obras_list'), 200)]);

        Bus::dispatchSync($this->legacyPayload(ProcessObrasSSI::class, [
            'cui' => ['private', 2192666], 'id' => ['private', $obra->id],
        ]));
        $this->assertSame('2023-01', $obra->refresh()->getRawOriginal('año_mes_primer_devengado'));

        $obra->forceFill(['situacion' => null])->saveQuietly();
        Bus::dispatchSync($this->legacyPayload(ProcessUpdateObra::class, [
            'nombreInversion' => ['private', 'MEJORAMIENTO DE LA VIA 1'], 'id' => ['private', $obra->id],
        ]));
        $this->assertSame('VIABLE', $obra->refresh()->situacion);
    }

    public function test_excel_payload(): void
    {
        Storage::fake('local');
        Http::fake(['*' => Http::response(Xlsx::mefSheet([['111', '01/01/2024', 'GR']]), 200, ['Content-Type' => 'vnd.openxmlformats-officedocument.spreadsheetml.sheet'])]);

        Bus::dispatchSync($this->legacyPayload(ProcessFromExcel::class, [
            'data' => ['public', ['tipo' => 'GR']], 'method' => ['public', 'store'], 'name' => ['public', 'endpoint_excel_1'],
        ]));

        $this->assertDatabaseHas('obras', ['codigo_unico_inversion' => '111']);
    }

    public function test_fix_ubication_payload(): void
    {
        $obra = $this->makeObra();
        $this->makeGeo($obra->id, coords: [-3.75, -73.25]);

        Bus::dispatchSync($this->legacyPayload(FixUbication::class, []));

        $point = \Illuminate\Support\Facades\DB::selectOne('SELECT ST_X(coordenadas) x FROM geo_obra WHERE obras_id = ?', [$obra->id]);
        $this->assertEqualsWithDelta(-73.25, $point->x, 0.0001);
    }
}
