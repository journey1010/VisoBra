<?php

namespace App\Scraping\Domain;

use App\Scraping\Domain\Exception\ScrapeFailed;

final class SheetRows
{
    /**
     * Rows of the MEF export ordered by registration date, newest first.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array{cui: ?string, nivel: ?string}>
     * @throws ScrapeFailed on a row whose "FECHA REGISTRO" is not dd/mm/yyyy
     */
    public static function newestFirst(array $rows): array
    {
        $dated = [];
        foreach ($rows as $i => $row) {
            $raw = $row['FECHA REGISTRO'] ?? null;
            $date = is_string($raw) ? \DateTimeImmutable::createFromFormat('!d/m/Y', $raw) : false;
            if ($date === false) {
                throw new ScrapeFailed('Fallo al mapear datos, error al procesar datos: fecha de registro invalida en la fila ' . ($i + 1));
            }

            $dated[] = [
                'date' => $date->format('Y-m-d'),
                'cui' => isset($row['CUI']) ? (string) $row['CUI'] : null,
                'nivel' => $row['NIVEL DE GOBIERNO'] ?? null,
            ];
        }

        usort($dated, fn ($a, $b) => $a['date'] <=> $b['date']);

        return array_map(
            fn ($row) => ['cui' => $row['cui'], 'nivel' => $row['nivel']],
            array_reverse($dated)
        );
    }

    /** @param list<array{cui: ?string, nivel: ?string}> $rows @return list<array{cui: string, nivel: string}> */
    public static function importable(array $rows): array
    {
        return array_values(array_filter($rows, fn ($row) => $row['cui'] !== null && $row['nivel'] !== null));
    }
}
