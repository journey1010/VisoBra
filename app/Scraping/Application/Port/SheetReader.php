<?php

namespace App\Scraping\Application\Port;

interface SheetReader
{
    /**
     * @param string $xlsx raw spreadsheet bytes
     * @return list<array<string, mixed>> one associative row per data row, keyed by the (trimmed) header
     */
    public function read(string $xlsx): array;
}
