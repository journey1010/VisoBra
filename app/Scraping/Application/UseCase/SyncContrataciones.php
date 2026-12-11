<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Mapping\ContratacionMapper;
use App\Scraping\Domain\Sources;

final class SyncContrataciones
{
    public function __construct(private SourceGateway $gateway, private ObraRepository $obras)
    {
    }

    /** @return bool false when the upstream has no (valid) contracts for the snip */
    public function handle(int $obraId, int|string $snip, SyncMode $mode): bool
    {
        $records = $this->gateway->fetch(Sources::contrataciones(), ['id' => $snip]);
        if ($records === null) {
            return false;
        }

        match ($mode) {
            SyncMode::Store => $this->obras->storeContrataciones($obraId, ContratacionMapper::forStore($records)),
            SyncMode::Update => $this->obras->updateContrataciones($obraId, ContratacionMapper::forUpdate($records)),
        };

        return true;
    }
}
