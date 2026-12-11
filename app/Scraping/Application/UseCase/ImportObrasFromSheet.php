<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\ScrapeCursor;
use App\Scraping\Application\Port\SheetReader;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\SheetRows;
use App\Scraping\Domain\Sources;

final class ImportObrasFromSheet
{
    public function __construct(
        private SourceGateway $gateway,
        private SheetReader $sheets,
        private ObraRepository $obras,
        private ScrapeCursor $cursor,
    ) {
    }

    /** @param array<string, mixed> $params export filters (government level, department, ...) */
    public function handle(array $params, SyncMode $mode, string $cursorName): void
    {
        $xlsx = $this->gateway->fetch(Sources::obrasExcel(), $params)
            ?? throw new ScrapeFailed('Falla al obtener datos para obras, PoblarObrasFromExcelTable');

        $rows = $this->sheets->read($xlsx);
        $count = count($rows);
        $ordered = SheetRows::newestFirst($rows);

        if ($mode === SyncMode::Store) {
            $this->cursor->start($cursorName, $count);
            $selected = $ordered;
        } else {
            $newRows = $this->cursor->advance($cursorName, $count, $count, $count);
            if ($newRows === 0) {
                return;
            }
            $selected = array_slice($ordered, 0, $newRows);
        }

        $this->obras->createMissing(SheetRows::importable($selected));
    }
}
