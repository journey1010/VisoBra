<?php

namespace App\Scraping\Application\Port;

interface ObraRepository
{
    public function findIdBySnip(string|int $snip): ?int;

    /** @return list<array{id:int, snip:string}> */
    public function idsWithSnip(): array;

    /** @return list<array{id:int, cui:string}> */
    public function activeIdsWithCui(): array;

    /** Always inserts a new row. */
    public function storeContrataciones(int $obraId, array $contrataciones): void;

    /** Replaces the obra's contracts; no-op when there is nothing to store. */
    public function updateContrataciones(int $obraId, array $contrataciones): void;

    /** Inserts a row unless there are no photos. */
    public function storeFotos(int $obraId, array $photoGroups): void;

    /** Overwrites existing photos (even with none); creates the row only when there are photos. */
    public function updateFotos(int $obraId, array $photoGroups): void;

    /**
     * @param list<array{columns: array, catalogs: array}> $mapped output of ObraFieldMapper::map()
     * @return list<int> ids of the created obras, same order as $mapped
     */
    public function createObras(array $mapped): array;

    /** @param array{columns: array, catalogs: array} $mapped */
    public function refreshObra(int $obraId, array $mapped): void;

    /** Active or unknown-state obras with a CUI. @return list<array{id:int, cui:string}> */
    public function idsForSsiRefresh(): array;

    /** @return list<array{id:int, name:string}> */
    public function activeIdsWithName(): array;

    public function knowsDepartment(string $name): bool;

    /** Stores the location unless the obra already has one. @param array{0: float, 1: float} $coordinates [smaller, larger] */
    public function saveLocation(int $obraId, string $departamento, string $provincia, string $distrito, array $coordinates): void;

    /** @return list<array{id:int, cui:string}> obras with a CUI and no location yet */
    public function idsWithoutLocation(): array;

    /** Swaps stored points whose X is greater than Y. */
    public function correctSwappedCoordinates(): void;

    /** Creates an obra (CUI + government level only) for every row whose CUI is not stored yet. @param list<array{cui:string, nivel:string}> $rows */
    public function createMissing(array $rows): void;
}
