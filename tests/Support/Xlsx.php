<?php

namespace Tests\Support;

use Box\Spout\Writer\Common\Creator\WriterEntityFactory;

class Xlsx
{
    /** Builds the MEF-style sheet: 4 filler rows, header on the 5th row (SpreedSheetHandler default headerOnRow(4) is 0-based). Returns file bytes. */
    public static function mefSheet(array $rows, array $headers = ['CUI', 'FECHA REGISTRO', 'NIVEL DE GOBIERNO']): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($path);
        foreach ([['Reporte'], ['Region'], ['Filtro'], ['Fecha']] as $filler) {
            $writer->addRow(WriterEntityFactory::createRowFromArray($filler));
        }
        $writer->addRow(WriterEntityFactory::createRowFromArray($headers));
        foreach ($rows as $row) {
            $writer->addRow(WriterEntityFactory::createRowFromArray($row));
        }
        $writer->close();

        $bytes = file_get_contents($path);
        unlink($path);

        return $bytes;
    }
}
