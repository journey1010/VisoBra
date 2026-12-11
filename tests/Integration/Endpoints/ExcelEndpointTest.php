<?php

namespace Tests\Integration\Endpoints;

use App\Exceptions\DataHandlerException;
use App\Exceptions\SpreedSheetException;
use App\Models\Metadata;
use App\Models\Obras;
use App\Services\ExcelEndpoint;
use App\Services\HttpClient;
use App\Services\SpreedSheetHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsData;
use Tests\TestCase;

class ExcelEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function endpoint(): ExcelEndpoint
    {
        return new ExcelEndpoint(new HttpClient(), new SpreedSheetHandler());
    }

    private function rows(): array
    {
        return [
            ['CUI' => '111', 'FECHA REGISTRO' => '01/01/2024', 'NIVEL DE GOBIERNO' => 'GR'],
            ['CUI' => '222', 'FECHA REGISTRO' => '15/03/2024', 'NIVEL DE GOBIERNO' => 'GL'],
            ['CUI' => '333', 'FECHA REGISTRO' => '10/02/2024', 'NIVEL DE GOBIERNO' => 'GN'],
        ];
    }

    public function test_store_creates_missing_obras_only(): void
    {
        $this->makeObra(['codigo_unico_inversion' => '111', 'nivel_gobierno' => 'GL']);

        $this->endpoint()->store($this->rows());

        $this->assertEqualsCanonicalizing(['111', '222', '333'], Obras::pluck('codigo_unico_inversion')->all());
        $this->assertSame('GL', Obras::where('codigo_unico_inversion', '111')->value('nivel_gobierno'));
        $this->assertSame('GL', Obras::where('codigo_unico_inversion', '222')->value('nivel_gobierno'));
    }

    public function test_store_skips_rows_without_cui_or_government_level(): void
    {
        $rows = $this->rows();
        $rows[] = ['CUI' => null, 'FECHA REGISTRO' => '02/02/2024', 'NIVEL DE GOBIERNO' => 'GR'];
        $rows[] = ['CUI' => '444', 'FECHA REGISTRO' => '03/03/2024', 'NIVEL DE GOBIERNO' => null];

        $this->endpoint()->store($rows);

        $this->assertSame(3, Obras::count());
        $this->assertFalse(Obras::where('codigo_unico_inversion', '444')->exists());
    }

    public function test_update_takes_only_the_most_recently_registered_rows(): void
    {
        $this->endpoint()->update(2, $this->rows());

        $this->assertEqualsCanonicalizing(['222', '333'], Obras::pluck('codigo_unico_inversion')->all());
    }

    public function test_update_does_not_duplicate_existing_obras(): void
    {
        $this->makeObra(['codigo_unico_inversion' => '222']);

        $this->endpoint()->update(3, $this->rows());

        $this->assertSame(3, Obras::count());
    }

    public function test_process_data_orders_by_registration_date_desc_by_default_and_asc_on_request(): void
    {
        $handler = new SpreedSheetHandler();
        $lazy = fn () => \Illuminate\Support\LazyCollection::make($this->rows());

        $this->assertSame(['222', '333', '111'], $handler->processData($lazy())->pluck('CUI')->values()->all());
        $this->assertSame(['111', '333', '222'], $handler->processData($lazy(), 'asc')->pluck('CUI')->values()->all());
    }

    public function test_process_data_pinned_is_lazy_so_bad_date_fails_on_enumeration_not_as_spreedsheet_exception(): void
    {
        $result = (new SpreedSheetHandler())->processData(\Illuminate\Support\LazyCollection::make([
            ['CUI' => '1', 'FECHA REGISTRO' => 'no-date', 'NIVEL DE GOBIERNO' => 'GR'],
        ]));

        try {
            $result->all();
            $this->fail('Enumerating a row with an invalid date must throw');
        } catch (\Throwable $e) {
            $this->assertNotInstanceOf(SpreedSheetException::class, $e);
            $this->assertInstanceOf(\InvalidArgumentException::class, $e);
        }
    }

    public function test_is_there_new_data_requires_metadata_for_given_name(): void
    {
        $this->expectException(DataHandlerException::class);
        $this->endpoint()->isThereNewData('endpoint_excel_1', 10, 10, 10);
    }

    public function test_is_there_new_data_compares_rows_and_updates_metadata(): void
    {
        Metadata::create(['pages_size' => 10, 'total_rows' => 10, 'total_pages' => 10, 'endpoint_name' => 'endpoint_excel_1']);
        $endpoint = $this->endpoint();

        $this->assertFalse($endpoint->isThereNewData('endpoint_excel_1', 10, 10, 10));
        $this->assertSame(5, $endpoint->isThereNewData('endpoint_excel_1', 15, 15, 15));
        $this->assertSame(15, Metadata::where('endpoint_name', 'endpoint_excel_1')->value('total_rows'));
    }
}
