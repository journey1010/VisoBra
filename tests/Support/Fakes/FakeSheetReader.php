<?php

namespace Tests\Support\Fakes;

use App\Scraping\Application\Port\SheetReader;

final class FakeSheetReader implements SheetReader
{
    /** @param list<array<string, mixed>> $rows */
    public function __construct(private array $rows)
    {
    }

    public function read(string $xlsx): array
    {
        return $this->rows;
    }
}
