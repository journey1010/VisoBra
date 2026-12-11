<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\Mapping\ObraFieldMapper;
use App\Scraping\Domain\Sources;

final class RefreshObraFromSsi
{
    public function __construct(private SourceGateway $gateway, private ObraRepository $obras)
    {
    }

    public function handle(int $obraId, int|string $cui): void
    {
        $records = $this->gateway->fetch(Sources::obrasSsi(), ['id' => $cui])
            ?? throw new ScrapeFailed("Update obra job: Error al obtener datos para la obra con id : $cui");

        $this->obras->refreshObra($obraId, ObraFieldMapper::map(Sources::obrasSsi(), $records[0]));
    }
}
