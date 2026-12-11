<?php

namespace App\Scraping\Application\UseCase;

use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\Sources;

final class LocateObra
{
    private const LAYERS = [0, 1];

    public function __construct(private SourceGateway $gateway, private ObraRepository $obras)
    {
    }

    public function handle(int $obraId, int|string $cui): void
    {
        foreach (self::LAYERS as $layer) {
            $response = $this->gateway->fetch(Sources::geobra($layer), ['where' => "UPPER(COD_UNICO) LIKE '%$cui%'"]);
            if ($response === null) {
                continue;
            }

            $attributes = $response['features'][0]['attributes'];
            if (!$this->obras->knowsDepartment($attributes['DEPARTAMEN'])) {
                continue;
            }

            $x = $attributes['X'];
            $y = $attributes['Y'];
            $this->obras->saveLocation(
                $obraId,
                $attributes['DEPARTAMEN'],
                $attributes['PROVINCIA'],
                $attributes['DISTRITO'],
                $x < $y ? [$x, $y] : [$y, $x],
            );

            return;
        }

        throw new ScrapeFailed("Geobra Job: Fallo al obtener datos para el codigo de inversion con id :$cui. Es posible que no existan registros en el portal de geoinvierte.");
    }
}
