<?php

namespace App\Scraping\Infrastructure;

use App\Models\Metadata;
use App\Scraping\Application\Port\ScrapeCursor;
use App\Scraping\Domain\Exception\ScrapeFailed;

final class EloquentScrapeCursor implements ScrapeCursor
{
    public function advance(string $name, int $pageSize, int $totalRows, int $totalPages): int
    {
        $metadata = Metadata::where('endpoint_name', $name)->first()
            ?? throw new ScrapeFailed('No hay registro de metadatos : table (metadata_list_obras)');

        $difference = $totalRows - $metadata->total_rows;
        if ($difference === 0) {
            return 0;
        }

        Metadata::upMetada($metadata->id, $pageSize, $totalRows, $totalPages, $name);

        return max($difference, 0);
    }

    public function start(string $name, int $total): void
    {
        if (!Metadata::where('endpoint_name', $name)->exists()) {
            Metadata::create([
                'pages_size' => $total,
                'total_rows' => $total,
                'total_pages' => $total,
                'endpoint_name' => $name,
            ]);
        }
    }
}
