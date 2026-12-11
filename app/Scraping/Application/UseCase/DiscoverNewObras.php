<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\ScrapeCursor;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\Mapping\ObraFieldMapper;
use App\Scraping\Domain\Sources;

final class DiscoverNewObras
{
    public const CURSOR = 'obras_endpoint';

    public function __construct(
        private SourceGateway $gateway,
        private ObraRepository $obras,
        private ScrapeCursor $cursor,
    ) {
    }

    /**
     * Stores the obras that appeared upstream since the last run.
     *
     * @return list<array{id:int, cui:int|string, snip:int|string}> the created obras, with the codes as the upstream sent them
     */
    public function handle(): array
    {
        $summary = $this->gateway->fetch(Sources::obras())
            ?? throw new ScrapeFailed('Consulta avanzada devolvio una respuesta con formato inesperado');

        foreach (['PageSize', 'TotalRows', 'TotalPage'] as $key) {
            isset($summary[$key]) || throw new ScrapeFailed("Consulta avanzada no informo [$key]");
        }

        $newRows = $this->cursor->advance(self::CURSOR, $summary['PageSize'], $summary['TotalRows'], $summary['TotalPage']);
        if ($newRows === 0) {
            return [];
        }

        $page = $this->gateway->fetch(Sources::obras(), ['PageIndex' => 1, 'PageSize' => $newRows])
            ?? throw new ScrapeFailed('Consulta avanzada devolvio una respuesta con formato inesperado');

        $source = Sources::obras();
        $ids = $this->obras->createObras(
            array_map(fn (array $record) => ObraFieldMapper::map($source, $record), $page['Data'])
        );

        $created = [];
        foreach ($page['Data'] as $i => $record) {
            $created[] = ['id' => $ids[$i], 'cui' => $record['CodigoUnico'], 'snip' => $record['Codigo']];
        }

        return $created;
    }
}
