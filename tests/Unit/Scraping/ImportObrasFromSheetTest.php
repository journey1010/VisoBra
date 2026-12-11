<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Application\UseCase\ImportObrasFromSheet;
use App\Scraping\Application\UseCase\SyncMode;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\SheetRows;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fakes\FakeSheetReader;
use Tests\Support\Fakes\FakeSourceGateway;
use Tests\Support\Fakes\InMemoryObraRepository;
use Tests\Support\Fakes\InMemoryScrapeCursor;

class ImportObrasFromSheetTest extends TestCase
{
    private function rows(): array
    {
        return [
            ['CUI' => '111', 'FECHA REGISTRO' => '01/01/2024', 'NIVEL DE GOBIERNO' => 'GR'],
            ['CUI' => '222', 'FECHA REGISTRO' => '15/03/2024', 'NIVEL DE GOBIERNO' => 'GL'],
            ['CUI' => '333', 'FECHA REGISTRO' => '10/02/2024', 'NIVEL DE GOBIERNO' => 'GN'],
        ];
    }

    private function useCase(array $rows, InMemoryObraRepository $repo, InMemoryScrapeCursor $cursor, ?FakeSourceGateway $gateway = null): ImportObrasFromSheet
    {
        return new ImportObrasFromSheet(
            $gateway ?? (new FakeSourceGateway())->respond('obras_excel', 'xlsx-bytes'),
            new FakeSheetReader($rows),
            $repo,
            $cursor,
        );
    }

    public function test_rows_are_ordered_newest_first_and_incomplete_rows_are_not_importable(): void
    {
        $ordered = SheetRows::newestFirst($this->rows() + [3 => ['CUI' => null, 'FECHA REGISTRO' => '02/02/2024', 'NIVEL DE GOBIERNO' => 'GR']]);

        $this->assertSame(['222', '333', null, '111'], array_column($ordered, 'cui'));
        $this->assertSame(['222', '333', '111'], array_column(SheetRows::importable($ordered), 'cui'));
    }

    public function test_an_invalid_date_fails_eagerly_with_a_scrape_failure(): void
    {
        $this->expectException(ScrapeFailed::class);
        SheetRows::newestFirst([['CUI' => '1', 'FECHA REGISTRO' => 'no-date', 'NIVEL DE GOBIERNO' => 'GR']]);
    }

    public function test_store_registers_the_cursor_and_imports_every_row(): void
    {
        $repo = new InMemoryObraRepository();
        $cursor = new InMemoryScrapeCursor();

        $this->useCase($this->rows(), $repo, $cursor)->handle(['tipo' => 'DPTO'], SyncMode::Store, 'endpoint_excel_2');

        $this->assertSame(3, $cursor->totals['endpoint_excel_2']);
        $this->assertSame(['222', '333', '111'], array_column($repo->imported, 'cui'));
    }

    public function test_update_imports_only_as_many_newest_rows_as_the_total_grew(): void
    {
        $repo = new InMemoryObraRepository();
        $cursor = new InMemoryScrapeCursor(['endpoint_excel_1' => 1]);

        $this->useCase($this->rows(), $repo, $cursor)->handle([], SyncMode::Update, 'endpoint_excel_1');

        $this->assertSame(['222', '333'], array_column($repo->imported, 'cui'));
        $this->assertSame(3, $cursor->totals['endpoint_excel_1']);
    }

    public function test_update_without_growth_imports_nothing(): void
    {
        $repo = new InMemoryObraRepository();

        $this->useCase($this->rows(), $repo, new InMemoryScrapeCursor(['endpoint_excel_1' => 3]))->handle([], SyncMode::Update, 'endpoint_excel_1');

        $this->assertSame([], $repo->imported);
    }

    public function test_update_requires_an_existing_cursor(): void
    {
        $this->expectException(ScrapeFailed::class);
        $this->useCase($this->rows(), new InMemoryObraRepository(), new InMemoryScrapeCursor())->handle([], SyncMode::Update, 'endpoint_excel_1');
    }

    public function test_an_unexpected_upstream_answer_is_a_failure_and_passes_the_filters_through(): void
    {
        $gateway = new FakeSourceGateway();

        try {
            $this->useCase($this->rows(), new InMemoryObraRepository(), new InMemoryScrapeCursor(), $gateway)->handle(['tipo' => 'GR', 'plie' => 16], SyncMode::Store, 'x');
            $this->fail('expected ScrapeFailed');
        } catch (ScrapeFailed $e) {
            $this->assertStringContainsString('Falla al obtener datos', $e->getMessage());
        }

        $this->assertSame(['tipo' => 'GR', 'plie' => 16], $gateway->calls[0]['params']);
    }
}
