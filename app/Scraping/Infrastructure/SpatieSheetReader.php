<?php

namespace App\Scraping\Infrastructure;

use App\Scraping\Application\Port\SheetReader;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelReader;

final class SpatieSheetReader implements SheetReader
{
    /** The MEF export carries four banner rows before the header (0-based index 4). */
    private const HEADER_ROW = 4;

    public function read(string $xlsx): array
    {
        $disk = Storage::disk('local');
        $name = Str::uuid() . '.xlsx';
        $disk->put($name, $xlsx);

        try {
            return SimpleExcelReader::create($disk->path($name))
                ->trimHeaderRow()
                ->headerOnRow(self::HEADER_ROW)
                ->getRows()
                ->values()
                ->all();
        } finally {
            $disk->delete($name);
        }
    }
}
