<?php

namespace App\Scraping\Application\Port;

use App\Scraping\Domain\Exception\SourceUnavailable;
use App\Scraping\Domain\Source;

interface SourceGateway
{
    /**
     * @param array<string, mixed> $params overrides merged over the source defaults
     * @return array|string|null decoded JSON, raw body (binary sources) or null when the response does not match the source shape
     * @throws SourceUnavailable
     */
    public function fetch(Source $source, array $params = []): array|string|null;
}
