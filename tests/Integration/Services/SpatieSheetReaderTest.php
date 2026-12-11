<?php

namespace Tests\Integration\Services;

use App\Scraping\Application\Port\SheetReader;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Xlsx;
use Tests\TestCase;

class SpatieSheetReaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_reads_rows_keyed_by_the_header_on_the_fifth_row_and_leaves_no_file_behind(): void
    {
        $rows = app(SheetReader::class)->read(Xlsx::mefSheet([['111', '01/01/2024', 'GR'], ['222', '15/03/2024', 'GL']]));

        $this->assertCount(2, $rows);
        $this->assertSame('GL', $rows[1]['NIVEL DE GOBIERNO']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_trims_headers(): void
    {
        $rows = app(SheetReader::class)->read(Xlsx::mefSheet([['111', '01/01/2024', 'GR']], [' CUI ', 'FECHA REGISTRO ', ' NIVEL DE GOBIERNO']));

        $this->assertSame(['CUI', 'FECHA REGISTRO', 'NIVEL DE GOBIERNO'], array_keys($rows[0]));
    }
}
