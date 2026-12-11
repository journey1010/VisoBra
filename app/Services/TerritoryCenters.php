<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Center of each territory = mean of the points of all its obras, independent of any report filter.
 * Cached; dropped whenever an obra location is stored or corrected.
 */
class TerritoryCenters
{
    public const PROVINCIA = 'provincia';
    public const DISTRITO = 'distrito';

    private const TTL_SECONDS = 604800;
    private const LOCATION = [
        self::PROVINCIA => ['provinces', 'p'],
        self::DISTRITO => ['districts', 'd'],
    ];

    /** @return array<string, array{lon: float, lat: float}> keyed by territory name */
    public function for(string $level): array
    {
        return Cache::remember(self::key($level), self::TTL_SECONDS, fn () => $this->compute($level));
    }

    /** Adds `lon` and `lat` (keeping the column order of the report) to every row of a totals query. */
    public function attach(Collection $rows, string $level): Collection
    {
        $centers = $this->for($level);

        return $rows->map(function ($row) use ($level, $centers) {
            $center = $centers[$row->{$level}] ?? ['lon' => null, 'lat' => null];

            return (object) [
                $level => $row->{$level},
                'lon' => $center['lon'],
                'lat' => $center['lat'],
                'total_items' => $row->total_items,
            ];
        });
    }

    public function forget(): void
    {
        foreach (array_keys(self::LOCATION) as $level) {
            Cache::forget(self::key($level));
        }
    }

    private static function key(string $level): string
    {
        return "territory_centers:$level";
    }

    private function compute(string $level): array
    {
        [$table, $alias] = self::LOCATION[$level];

        return DB::table('geo_obra as g')
            ->join("$table as $alias", "$alias.name", '=', "g.$level")
            ->where("$alias.department_id", 16)
            ->groupBy("g.$level")
            ->selectRaw("g.$level as name, AVG(ST_X(g.coordenadas)) as lon, AVG(ST_Y(g.coordenadas)) as lat")
            ->get()
            ->mapWithKeys(fn ($row) => [$row->name => ['lon' => (float) $row->lon, 'lat' => (float) $row->lat]])
            ->all();
    }
}
