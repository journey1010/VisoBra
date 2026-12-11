<?php

namespace App\Scraping\Application\Port;

interface ScrapeCursor
{
    /**
     * Compares the upstream total with the last one seen and remembers the new total.
     *
     * @return int number of new rows, 0 when nothing new (including a shrunken total)
     * @throws \App\Scraping\Domain\Exception\ScrapeFailed when the cursor row for $name does not exist
     */
    public function advance(string $name, int $pageSize, int $totalRows, int $totalPages): int;

    /** Creates the cursor row with $total as last seen total unless it already exists. */
    public function start(string $name, int $total): void;
}
