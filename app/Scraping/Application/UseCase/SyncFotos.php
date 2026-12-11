<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Mapping\FotoMapper;
use App\Scraping\Domain\Sources;

final class SyncFotos
{
    public function __construct(private SourceGateway $gateway, private ObraRepository $obras)
    {
    }

    public function handle(int $obraId, int|string $cui, SyncMode $mode): bool
    {
        $records = $this->gateway->fetch(Sources::fotos(), ['id' => $cui]);
        if ($records === null) {
            return false;
        }

        $groups = FotoMapper::groups($records);
        match ($mode) {
            SyncMode::Store => $this->obras->storeFotos($obraId, $groups),
            SyncMode::Update => $this->obras->updateFotos($obraId, $groups),
        };

        return true;
    }
}
