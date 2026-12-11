<?php

namespace App\Services;

use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Support\LazyCollection;

/** Writes the downloadable report of the obras search (presentation concern). */
class SpreedSheetHandler
{
    public function makeReport(LazyCollection $collection, string $path)
    {      
        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($path);

        /**Stylign headers */
        $style = (new StyleBuilder())
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBackgroundColor(Color::YELLOW)
            ->build();

        $headers = WriterEntityFactory::createRowFromArray([
            'Código único de Inversión',
            'Código SNIP',
            'Nombre Inversión',
            'Estado Inversión',
            'Monto Viable',
            'Función',
            'Subprograma',
            'Programa',
            'Sector',
            'Provincia',
            'Distrito'
        ], $style);
        
        $writer->addRow($headers);
        
        $collection->each(function($items) use ($writer){
            $row = WriterEntityFactory::createRowFromArray([
                $items->codigoUnicoInversion,
                $items->codigo_snip,
                $items->nombreInversion,
                $items->estadoInversion,
                $items->montoViable,
                $items->funcion, 
                $items->subprograma,
                $items->programa,
                $items->sector,
                $items->provincia,
                $items->distrito
            ]);
            $writer->addRow($row);
        });
        
        $writer->close();
    }
}
