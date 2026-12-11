<?php

namespace App\Scraping\Infrastructure;

use App\Models\Contrataciones;
use App\Models\Fotos;
use App\Models\Funcion;
use App\Models\Geobra;
use App\Models\Obras;
use App\Models\Programa;
use App\Models\Sector;
use App\Models\Subprograma;
use App\Scraping\Application\Port\ObraRepository;
use App\Services\TerritoryCenters;
use Illuminate\Support\Facades\DB;

final class EloquentObraRepository implements ObraRepository
{
    public function __construct(private TerritoryCenters $centers)
    {
    }

    public function findIdBySnip(string|int $snip): ?int
    {
        return Obras::where('codigo_snip', $snip)->value('id');
    }

    public function idsWithSnip(): array
    {
        return Obras::select('id', 'codigo_snip')
            ->whereNotNull('codigo_snip')
            ->get()
            ->map(fn ($o) => ['id' => $o->id, 'snip' => (string) $o->codigo_snip])
            ->all();
    }

    public function activeIdsWithCui(): array
    {
        return Obras::select('id', 'codigo_unico_inversion')
            ->where('estado_inversion', 'ACTIVO')
            ->whereNotNull('codigo_unico_inversion')
            ->get()
            ->map(fn ($o) => ['id' => $o->id, 'cui' => (string) $o->codigo_unico_inversion])
            ->all();
    }

    public function storeContrataciones(int $obraId, array $contrataciones): void
    {
        Contrataciones::create(['obra_id' => $obraId, 'contrataciones' => $contrataciones]);
    }

    public function updateContrataciones(int $obraId, array $contrataciones): void
    {
        if ($contrataciones === []) {
            return;
        }

        Contrataciones::updateOrCreate(['obra_id' => $obraId], ['contrataciones' => $contrataciones]);
    }

    public function storeFotos(int $obraId, array $photoGroups): void
    {
        if ($photoGroups === []) {
            return;
        }

        Fotos::create(['obra_id' => $obraId, 'files_path' => $photoGroups]);
    }

    public function updateFotos(int $obraId, array $photoGroups): void
    {
        $existing = Fotos::where('obra_id', $obraId)->first();
        if ($existing) {
            $existing->files_path = $photoGroups;
            $existing->save();
            return;
        }

        $this->storeFotos($obraId, $photoGroups);
    }

    public function createObras(array $mapped): array
    {
        return array_map(fn (array $m) => Obras::create($this->attributes($m))->id, $mapped);
    }

    public function refreshObra(int $obraId, array $mapped): void
    {
        $obra = Obras::findOrFail($obraId);
        $obra->fill($this->attributes($mapped) + ['updated_at' => date('Y-m-d H:i:s')]);
        $obra->save();
    }

    public function idsForSsiRefresh(): array
    {
        return Obras::select('id', 'codigo_unico_inversion')
            ->where(fn ($q) => $q->where('estado_inversion', 'ACTIVO')->orWhereNull('estado_inversion'))
            ->whereNotNull('codigo_unico_inversion')
            ->get()
            ->map(fn ($o) => ['id' => $o->id, 'cui' => (string) $o->codigo_unico_inversion])
            ->all();
    }

    public function activeIdsWithName(): array
    {
        return Obras::select('id', 'nombre_inversion')
            ->where('estado_inversion', 'ACTIVO')
            ->whereNotNull('nombre_inversion')
            ->get()
            ->map(fn ($o) => ['id' => $o->id, 'name' => $o->nombre_inversion])
            ->all();
    }

    public function knowsDepartment(string $name): bool
    {
        return DB::table('departments')->where('name', 'like', '%' . $name . '%')->exists();
    }

    public function saveLocation(int $obraId, string $departamento, string $provincia, string $distrito, array $coordinates): void
    {
        if (Geobra::where('obras_id', $obraId)->exists()) {
            return;
        }

        Geobra::create([
            'obras_id' => $obraId,
            'provincia' => $provincia,
            'departamento' => $departamento,
            'distrito' => $distrito,
            'coordenadas' => $coordinates,
        ]);

        $this->centers->forget();
    }

    public function idsWithoutLocation(): array
    {
        return DB::table('obras as o')
            ->leftJoin('geo_obra as g', 'o.id', '=', 'g.obras_id')
            ->select('o.id as id', 'o.codigo_unico_inversion as cui')
            ->whereNull('g.obras_id')
            ->whereNotNull('o.codigo_unico_inversion')
            ->get()
            ->map(fn ($o) => ['id' => $o->id, 'cui' => (string) $o->cui])
            ->all();
    }

    public function correctSwappedCoordinates(): void
    {
        DB::table('geo_obra')
            ->whereRaw('ST_X(coordenadas) > ST_Y(coordenadas)')
            ->update([
                'coordenadas' => DB::raw("ST_GeomFromText(CONCAT('POINT(', ST_Y(coordenadas), ' ', ST_X(coordenadas), ')'))"),
            ]);

        $this->centers->forget();
    }

    public function createMissing(array $rows): void
    {
        foreach ($rows as $row) {
            if (!Obras::where('codigo_unico_inversion', $row['cui'])->exists()) {
                Obras::create(['codigo_unico_inversion' => $row['cui'], 'nivel_gobierno' => $row['nivel']]);
            }
        }
    }

    private function attributes(array $mapped): array
    {
        $models = [
            'funcion_id' => Funcion::class,
            'programa_id' => Programa::class,
            'subprograma_id' => Subprograma::class,
            'sector_id' => Sector::class,
        ];

        $ids = [];
        foreach ($mapped['catalogs'] as $column => $name) {
            $ids[$column] = $name === null ? null : $models[$column]::firstOrCreate(['nombre' => $name])->id;
        }

        return $mapped['columns'] + $ids;
    }
}
