<?php

namespace Tests\Support;

use App\Models\Obras;
use Illuminate\Support\Facades\DB;

trait SeedsData
{
    protected function makeObra(array $attributes = []): Obras
    {
        static $n = 0;
        $n++;

        return Obras::create(array_merge([
            'codigo_unico_inversion' => (string) (1000000 + $n),
            'codigo_snip' => (string) (200000 + $n),
            'nombre_inversion' => "OBRA DE PRUEBA $n",
            'estado_inversion' => 'ACTIVO',
            'nivel_gobierno' => 'GR',
            'monto_viable' => 1000,
        ], $attributes));
    }

    protected function seedLoreto(): void
    {
        DB::table('departments')->insertOrIgnore(['id' => 16, 'name' => 'Loreto']);
        DB::table('provinces')->insertOrIgnore(['id' => 1601, 'name' => 'MAYNAS', 'department_id' => 16]);
        DB::table('districts')->insertOrIgnore(['id' => 160101, 'name' => 'IQUITOS', 'province_id' => 1601, 'department_id' => 16]);
    }

    protected function makeGeo(int $obraId, string $provincia = 'MAYNAS', string $distrito = 'IQUITOS', array $coords = [-73.25, -3.75]): void
    {
        DB::table('geo_obra')->insert([
            'obras_id' => $obraId,
            'provincia' => $provincia,
            'distrito' => $distrito,
            'departamento' => 'LORETO',
            'coordenadas' => DB::raw("ST_GeomFromText('POINT($coords[0] $coords[1])')"),
        ]);
    }

    /** Three obras: A active GR with location/contracts/photos, B closed GL with location, C active GN without location. */
    protected function seedPortfolio(): array
    {
        $this->seedLoreto();
        \Illuminate\Support\Facades\DB::table('districts')->insertOrIgnore(['id' => 160102, 'name' => 'PUNCHANA', 'province_id' => 1601, 'department_id' => 16]);

        $salud = \App\Models\Funcion::create(['nombre' => 'SALUD']);
        $educ = \App\Models\Funcion::create(['nombre' => 'EDUCACION']);
        $sector = \App\Models\Sector::create(['nombre' => 'SECTOR UNO']);

        $a = $this->makeObra([
            'codigo_unico_inversion' => '111', 'codigo_snip' => '11', 'nombre_inversion' => 'MEJORAMIENTO DE CARRETERA',
            'estado_inversion' => 'ACTIVO', 'nivel_gobierno' => 'GR', 'funcion_id' => $salud->id, 'sector_id' => $sector->id,
            'monto_viable' => 5000, 'año_mes_ultimo_devengado' => '202406',
        ]);
        $b = $this->makeObra([
            'codigo_unico_inversion' => '222', 'codigo_snip' => '22', 'nombre_inversion' => 'CONSTRUCCION DE COLEGIO',
            'estado_inversion' => 'CERRADO', 'nivel_gobierno' => 'GL', 'funcion_id' => $educ->id,
            'año_mes_ultimo_devengado' => '202301',
        ]);
        $c = $this->makeObra([
            'codigo_unico_inversion' => '333', 'codigo_snip' => '33', 'nombre_inversion' => 'AMPLIACION DE POSTA',
            'estado_inversion' => 'ACTIVO', 'nivel_gobierno' => 'GN', 'año_mes_ultimo_devengado' => '202405',
        ]);

        $this->makeGeo($a->id, 'MAYNAS', 'IQUITOS', [-73.25, -3.75]);
        $this->makeGeo($b->id, 'MAYNAS', 'PUNCHANA', [-73.20, -3.70]);
        \App\Models\Contrataciones::create(['obra_id' => $a->id, 'contrataciones' => [['NUM_CONTRATO' => 'CT-001']]]);
        \App\Models\Fotos::create(['obra_id' => $a->id, 'files_path' => [['https://example.test/a1.jpg', 'https://example.test/a2.jpg']]]);

        return [$a, $b, $c];
    }
}
