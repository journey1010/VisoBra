<?php

namespace Tests\Integration\Services;

use App\Services\SpreedSheetHandler;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Spatie\SimpleExcel\SimpleExcelReader;
use Tests\Support\Xlsx;
use Tests\TestCase;

class SpreedSheetHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_store_import_and_drop_roundtrip(): void
    {
        $handler = new SpreedSheetHandler();
        $bytes = Xlsx::mefSheet([['111', '01/01/2024', 'GR'], ['222', '15/03/2024', 'GL']]);

        $path = $handler->store($bytes);

        $this->assertNotNull($path);
        $this->assertStringEndsWith('.xlsx', $path);
        Storage::disk('local')->assertExists($handler->name);

        $rows = $handler->importSpreedSheet($path)->toArray();
        $this->assertCount(2, $rows);
        $this->assertSame('GL', $rows[1]['NIVEL DE GOBIERNO']);

        $handler->drop();
        Storage::disk('local')->assertMissing($handler->name);
    }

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
