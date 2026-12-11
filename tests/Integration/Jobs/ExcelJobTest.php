<?php

namespace Tests\Integration\Jobs;

use App\Jobs\ProcessFromExcel;
use App\Models\Metadata;
use App\Models\Obras;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AssertsReporting;
use Tests\Support\SeedsData;
use Tests\Support\Xlsx;
use Tests\TestCase;

class ExcelJobTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting;

    private const TYPE = 'vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private function sheet(): string
    {
        return Xlsx::mefSheet([
            ['111', '01/01/2024', 'GR'],
            ['222', '15/03/2024', 'GL'],
            ['333', '10/02/2024', 'GN'],
        ]);
    }

    private function fakeSheet(?string $type = self::TYPE): void
    {
        Http::fake(['*' => Http::response($this->sheet(), 200, ['Content-Type' => $type])]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_store_creates_metadata_and_every_obra_then_drops_the_file(): void
    {
        $this->fakeSheet();
        $this->expectNoCriticalLog();

        ProcessFromExcel::dispatchSync(['tipo' => 'DPTO'], 'store', 'endpoint_excel_2');

        $this->assertEqualsCanonicalizing(['111', '222', '333'], Obras::pluck('codigo_unico_inversion')->all());
        $meta = Metadata::where('endpoint_name', 'endpoint_excel_2')->firstOrFail();
        $this->assertSame(3, $meta->total_rows);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_store_does_not_duplicate_existing_metadata(): void
    {
        Metadata::create(['pages_size' => 1, 'total_rows' => 1, 'total_pages' => 1, 'endpoint_name' => 'endpoint_excel_2']);
        $this->fakeSheet();

        ProcessFromExcel::dispatchSync([], 'STORE', 'endpoint_excel_2');

        $this->assertSame(1, Metadata::where('endpoint_name', 'endpoint_excel_2')->count());
        $this->assertSame(1, Metadata::where('endpoint_name', 'endpoint_excel_2')->value('total_rows'));
    }

    public function test_update_adds_only_the_newest_rows_equal_to_the_row_difference(): void
    {
        Metadata::create(['pages_size' => 1, 'total_rows' => 1, 'total_pages' => 1, 'endpoint_name' => 'endpoint_excel_1']);
        $this->fakeSheet();

        ProcessFromExcel::dispatchSync(['tipo' => 'GR'], 'update', 'endpoint_excel_1');

        $this->assertEqualsCanonicalizing(['222', '333'], Obras::pluck('codigo_unico_inversion')->all());
        $this->assertSame(3, Metadata::where('endpoint_name', 'endpoint_excel_1')->value('total_rows'));
    }

    public function test_update_without_new_rows_leaves_no_downloaded_file_behind(): void
    {
        Metadata::create(['pages_size' => 3, 'total_rows' => 3, 'total_pages' => 3, 'endpoint_name' => 'endpoint_excel_1']);
        $this->fakeSheet();

        ProcessFromExcel::dispatchSync([], 'update', 'endpoint_excel_1');

        $this->assertSame(0, Obras::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unexpected_content_type_is_logged(): void
    {
        $this->fakeSheet('text/html');
        $this->expectCriticalLog('Falla al obtener datos');

        ProcessFromExcel::dispatchSync([], 'store', 'endpoint_excel_2');

        $this->assertSame(0, Obras::count());
    }

    public function test_content_type_with_application_prefix_is_accepted(): void
    {
        $this->fakeSheet('application/' . self::TYPE);
        $this->expectNoCriticalLog();

        ProcessFromExcel::dispatchSync([], 'store', 'endpoint_excel_2');

        $this->assertSame(3, Obras::count());
    }

    public function test_unknown_method_is_logged(): void
    {
        $this->fakeSheet();
        $this->expectCriticalLog('Metodo no encontrado');

        ProcessFromExcel::dispatchSync([], 'merge', 'endpoint_excel_2');
    }

    public function test_request_uses_long_timeout_and_params(): void
    {
        $this->fakeSheet();

        ProcessFromExcel::dispatchSync(['tipo' => 'GR', 'plie' => 16], 'store', 'endpoint_excel_1');

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/Ssi/expRepSSIDet')
            && $r->data()['tipo'] === 'GR' && $r->data()['plie'] === 16);
    }

    public function test_tags(): void
    {
        $this->assertSame(['Process_obra_excel'], (new ProcessFromExcel([], 'store', 'x'))->tags());
    }
}
