<?php

namespace Tests\Support\Fakes;

use App\Scraping\Application\Port\ObraRepository;

final class InMemoryObraRepository implements ObraRepository
{
    /** @var array<int, array> obraId => contratos */
    public array $contrataciones = [];

    /** @var array<int, array> obraId => grupos de fotos */
    public array $fotos = [];

    /** @var array<int, array{snip:string, cui:string, active:bool}> */
    public array $obras = [];

    public function findIdBySnip(string|int $snip): ?int
    {
        foreach ($this->obras as $id => $obra) {
            if ($obra['snip'] === (string) $snip) {
                return $id;
            }
        }

        return null;
    }

    public function idsWithSnip(): array
    {
        return array_values(array_map(fn ($id) => ['id' => $id, 'snip' => $this->obras[$id]['snip']], array_keys($this->obras)));
    }

    public function activeIdsWithCui(): array
    {
        $out = [];
        foreach ($this->obras as $id => $obra) {
            if ($obra['active']) {
                $out[] = ['id' => $id, 'cui' => $obra['cui']];
            }
        }

        return $out;
    }

    public function storeContrataciones(int $obraId, array $contrataciones): void
    {
        $this->contrataciones[$obraId] = $contrataciones;
    }

    public function updateContrataciones(int $obraId, array $contrataciones): void
    {
        if ($contrataciones !== []) {
            $this->contrataciones[$obraId] = $contrataciones;
        }
    }

    public function storeFotos(int $obraId, array $photoGroups): void
    {
        if ($photoGroups !== []) {
            $this->fotos[$obraId] = $photoGroups;
        }
    }

    public function updateFotos(int $obraId, array $photoGroups): void
    {
        if (isset($this->fotos[$obraId]) || $photoGroups !== []) {
            $this->fotos[$obraId] = $photoGroups;
        }
    }

    /** @var array<int, array> obraId => mapped payload received on create/refresh */
    public array $mapped = [];

    /** @var list<int> */
    public array $refreshed = [];

    private int $nextId = 100;

    public function createObras(array $mapped): array
    {
        $ids = [];
        foreach ($mapped as $m) {
            $ids[] = $id = $this->nextId++;
            $this->mapped[$id] = $m;
        }

        return $ids;
    }

    public function refreshObra(int $obraId, array $mapped): void
    {
        $this->refreshed[] = $obraId;
        $this->mapped[$obraId] = $mapped;
    }

    public function idsForSsiRefresh(): array
    {
        return [];
    }

    public function activeIdsWithName(): array
    {
        return [];
    }

    /** @var list<string> */
    public array $departments = [];

    /** @var array<int, array> obraId => location */
    public array $locations = [];

    public bool $coordinatesCorrected = false;

    public function knowsDepartment(string $name): bool
    {
        return in_array(strtolower($name), array_map('strtolower', $this->departments), true);
    }

    public function saveLocation(int $obraId, string $departamento, string $provincia, string $distrito, array $coordinates): void
    {
        $this->locations[$obraId] ??= compact('departamento', 'provincia', 'distrito', 'coordinates');
    }

    public function idsWithoutLocation(): array
    {
        return [];
    }

    public function correctSwappedCoordinates(): void
    {
        $this->coordinatesCorrected = true;
    }

    /** @var list<array{cui:string, nivel:string}> */
    public array $imported = [];

    public function createMissing(array $rows): void
    {
        foreach ($rows as $row) {
            if (!in_array($row['cui'], array_column($this->imported, 'cui'), true)) {
                $this->imported[] = $row;
            }
        }
    }
}
