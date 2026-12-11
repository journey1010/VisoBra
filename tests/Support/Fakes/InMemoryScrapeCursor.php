<?php

namespace Tests\Support\Fakes;

use App\Scraping\Application\Port\ScrapeCursor;
use App\Scraping\Domain\Exception\ScrapeFailed;

final class InMemoryScrapeCursor implements ScrapeCursor
{
    /** @param array<string,int> $totals last seen total per cursor name */
    public function __construct(public array $totals = [])
    {
    }

    public function advance(string $name, int $pageSize, int $totalRows, int $totalPages): int
    {
        $last = $this->totals[$name] ?? throw new ScrapeFailed('No hay registro de metadatos');
        $this->totals[$name] = $totalRows;

        return max($totalRows - $last, 0);
    }

    public function start(string $name, int $total): void
    {
        $this->totals[$name] ??= $total;
    }
}
