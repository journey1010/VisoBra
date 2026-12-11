<?php

namespace App\Scraping\Domain\Mapping;

final class ContratacionMapper
{
    private const FIELDS = [
        'FEC_CONVOCATORIA',
        'NUM_CONTRATO',
        'DES_PROCESO',
        'FEC_SUSCRIPCION',
        'NOM_CONTRATISTA',
        'URL_CONTRATO',
        'MTO_TOTAL',
    ];

    /** Every field of every record, missing ones as null. */
    public static function forStore(array $records): array
    {
        return array_values(array_map(
            fn (array $record) => array_combine(self::FIELDS, array_map(fn ($f) => $record[$f] ?? null, self::FIELDS)),
            $records
        ));
    }

    /** Only non-null fields; records left empty are dropped. */
    public static function forUpdate(array $records): array
    {
        $kept = [];
        foreach ($records as $record) {
            $fields = [];
            foreach (self::FIELDS as $field) {
                if (($record[$field] ?? null) !== null) {
                    $fields[$field] = $record[$field];
                }
            }
            if ($fields !== []) {
                $kept[] = $fields;
            }
        }

        return $kept;
    }
}
