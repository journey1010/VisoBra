<?php

namespace Tests\Integration\Services;

use App\Services\SpreedSheetHandler;
use Illuminate\Support\LazyCollection;
use Spatie\SimpleExcel\SimpleExcelReader;
use Tests\TestCase;

class SpreedSheetHandlerTest extends TestCase
{
    public function test_make_report_writes_expected_header_and_rows(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rep') . '.xlsx';
        $item = (object) [
            'codigoUnicoInversion' => '2192666', 'codigo_snip' => '294474', 'nombreInversion' => 'OBRA',
            'estadoInversion' => 'ACTIVO', 'montoViable' => 10, 'funcion' => 'F', 'subprograma' => 'SP',
            'programa' => 'P', 'sector' => 'S', 'provincia' => 'MAYNAS', 'distrito' => 'IQUITOS',
        ];

        (new SpreedSheetHandler())->makeReport(LazyCollection::make([$item]), $path);

        $rows = SimpleExcelReader::create($path)->getRows()->toArray();
        unlink($path);
        $this->assertSame(
            ['Código único de Inversión', 'Código SNIP', 'Nombre Inversión', 'Estado Inversión', 'Monto Viable', 'Función', 'Subprograma', 'Programa', 'Sector', 'Provincia', 'Distrito'],
            array_keys($rows[0])
        );
        $this->assertSame('OBRA', $rows[0]['Nombre Inversión']);
        $this->assertSame('IQUITOS', $rows[0]['Distrito']);
    }
}
