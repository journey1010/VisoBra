<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\Mapping\ObraFieldMapper;
use App\Scraping\Domain\Sources;

final class RefreshObraByName
{
    public function __construct(private SourceGateway $gateway, private ObraRepository $obras)
    {
    }

    public function handle(int $obraId, string $name): void
    {
        $page = $this->gateway->fetch(Sources::obras(), ['cboNom' => 5, 'txtNom' => $name])
            ?? throw new ScrapeFailed("Update obra job: Error al obtener datos para la obra con id : $obraId");

        $this->obras->refreshObra(
            $obraId,
            ObraFieldMapper::map(Sources::obras(), $page['Data'][0], ObraFieldMapper::IDENTITY_KEYS)
        );
    }
}
