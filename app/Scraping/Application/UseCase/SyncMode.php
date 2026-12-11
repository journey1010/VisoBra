<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Domain\Exception\ScrapeFailed;

enum SyncMode: string
{
    case Store = 'store';
    case Update = 'update';

    public static function parse(string $raw): self
    {
        return self::tryFrom(strtolower($raw))
            ?? throw new ScrapeFailed("Metodo no encontrado: $raw");
    }
}
