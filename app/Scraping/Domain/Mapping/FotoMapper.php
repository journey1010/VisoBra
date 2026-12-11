<?php

namespace App\Scraping\Domain\Mapping;

final class FotoMapper
{
    private const FIELDS = ['RUTA_FOTO', 'RUTA_FOTO_2', 'RUTA_FOTO_3', 'RUTA_FOTO_4'];
    private const NO_PHOTO = 'No se encontraron fotos.';

    /** One list of real photo paths per upstream record; records without photos are omitted. */
    public static function groups(array $records): array
    {
        $groups = [];
        foreach ($records as $record) {
            $paths = [];
            foreach (self::FIELDS as $field) {
                $path = $record[$field] ?? null;
                if ($path !== null && $path !== self::NO_PHOTO) {
                    $paths[] = $path;
                }
            }
            if ($paths !== []) {
                $groups[] = $paths;
            }
        }

        return $groups;
    }
}
