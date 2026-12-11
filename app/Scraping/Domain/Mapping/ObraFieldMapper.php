<?php

namespace App\Scraping\Domain\Mapping;

use App\Scraping\Domain\Source;

final class ObraFieldMapper
{
    /** Upstream list keys that identify an obra; a refresh by name must not rewrite them. */
    public const IDENTITY_KEYS = ['Funcion', 'Programa', 'Subprograma', 'Sector', 'CodigoUnico', 'Codigo', 'Nombre'];

    public const CATALOG_COLUMNS = ['funcion_id', 'programa_id', 'subprograma_id', 'sector_id'];

    /**
     * @param list<string> $skipKeys upstream keys to leave out
     * @return array{columns: array<string, mixed>, catalogs: array<string, ?string>} catalogs carry the catalog name per *_id column
     */
    public static function map(Source $source, array $record, array $skipKeys = []): array
    {
        $columns = [];
        $catalogs = [];

        foreach ($source->fieldMap as $key => $column) {
            if (in_array($key, $skipKeys, true)) {
                continue;
            }

            $value = $record[$key] ?? null;
            if (in_array($column, self::CATALOG_COLUMNS, true)) {
                $catalogs[$column] = $value;
            } else {
                $columns[$column] = $value;
            }
        }

        return ['columns' => $columns, 'catalogs' => $catalogs];
    }
}
