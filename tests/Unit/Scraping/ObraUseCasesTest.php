<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Application\UseCase\DiscoverNewObras;
use App\Scraping\Application\UseCase\RefreshObraByName;
use App\Scraping\Application\UseCase\RefreshObraFromSsi;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\Mapping\ObraFieldMapper;
use App\Scraping\Domain\Sources;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fakes\FakeSourceGateway;
use Tests\Support\Fakes\InMemoryObraRepository;
use Tests\Support\Fakes\InMemoryScrapeCursor;
use Tests\Support\Fixtures;

class ObraUseCasesTest extends TestCase
{
    public function test_mapper_separates_catalog_names_from_columns(): void
    {
        $mapped = ObraFieldMapper::map(Sources::obras(), Fixtures::record('obras_list'));

        $this->assertSame(2192666, $mapped['columns']['codigo_unico_inversion']);
        $this->assertSame('MEJORAMIENTO DE LA VIA 1', $mapped['columns']['nombre_inversion']);
        $this->assertSame(
            ['funcion_id' => 'TRANSPORTE', 'programa_id' => 'TRANSPORTE TERRESTRE', 'subprograma_id' => 'VIAS URBANAS', 'sector_id' => 'TRANSPORTES Y COMUNICACIONES'],
            $mapped['catalogs']
        );
        $this->assertCount(42, $mapped['columns'] + $mapped['catalogs']);
    }

    public function test_mapper_skips_requested_upstream_keys_and_does_not_keep_state_between_calls(): void
    {
        $record = Fixtures::record('obras_list');

        $refresh = ObraFieldMapper::map(Sources::obras(), $record, ObraFieldMapper::IDENTITY_KEYS);
        $again = ObraFieldMapper::map(Sources::obras(), $record);

        $this->assertSame([], $refresh['catalogs']);
        $this->assertArrayNotHasKey('nombre_inversion', $refresh['columns']);
        $this->assertCount(35, $refresh['columns']);
        $this->assertCount(42, $again['columns'] + $again['catalogs']);
    }

    public function test_mapper_tolerates_missing_upstream_keys(): void
    {
        $mapped = ObraFieldMapper::map(Sources::obrasSsi(), ['FUNCION' => 'X']);

        $this->assertNull($mapped['columns']['nombre_inversion']);
        $this->assertSame('X', $mapped['catalogs']['funcion_id']);
    }

    public function test_discover_stores_new_obras_with_a_page_of_size_equal_to_the_new_rows(): void
    {
        $gateway = (new FakeSourceGateway())->respond('obras', Fixtures::load('obras_list'));
        $repo = new InMemoryObraRepository();
        $cursor = new InMemoryScrapeCursor(['obras_endpoint' => 0]);

        $created = (new DiscoverNewObras($gateway, $repo, $cursor))->handle();

        $this->assertSame([[], ['PageIndex' => 1, 'PageSize' => 2]], array_column($gateway->calls, 'params'));
        $this->assertSame(
            [['id' => 100, 'cui' => 2192666, 'snip' => 294474], ['id' => 101, 'cui' => 2192667, 'snip' => 294475]],
            $created
        );
        $this->assertSame(2192666, $repo->mapped[100]['columns']['codigo_unico_inversion']);
        $this->assertSame(2, $cursor->totals['obras_endpoint']);
    }

    public function test_discover_does_nothing_when_total_did_not_grow(): void
    {
        $gateway = (new FakeSourceGateway())->respond('obras', Fixtures::load('obras_list'));
        $repo = new InMemoryObraRepository();

        foreach ([2, 5] as $alreadySeen) {
            $created = (new DiscoverNewObras($gateway, $repo, new InMemoryScrapeCursor(['obras_endpoint' => $alreadySeen])))->handle();
            $this->assertSame([], $created);
        }
        $this->assertCount(2, $gateway->calls);
        $this->assertSame([], $repo->mapped);
    }

    public function test_discover_fails_on_unexpected_upstream_shape_and_on_missing_cursor(): void
    {
        $repo = new InMemoryObraRepository();

        try {
            (new DiscoverNewObras(new FakeSourceGateway(), $repo, new InMemoryScrapeCursor(['obras_endpoint' => 0])))->handle();
            $this->fail('expected ScrapeFailed');
        } catch (ScrapeFailed) {
        }

        $this->expectException(ScrapeFailed::class);
        (new DiscoverNewObras((new FakeSourceGateway())->respond('obras', Fixtures::load('obras_list')), $repo, new InMemoryScrapeCursor()))->handle();
    }

    public function test_refresh_from_ssi_maps_everything_including_identity_columns(): void
    {
        $gateway = (new FakeSourceGateway())->respond('obras_ssi', Fixtures::load('obras_ssi'));
        $repo = new InMemoryObraRepository();

        (new RefreshObraFromSsi($gateway, $repo))->handle(5, 2192666);

        $this->assertSame(['id' => 2192666], $gateway->calls[0]['params']);
        $this->assertSame('MEJORAMIENTO DE LA VIA 1', $repo->mapped[5]['columns']['nombre_inversion']);
        $this->assertSame('TRANSPORTE', $repo->mapped[5]['catalogs']['funcion_id']);
    }

    public function test_refresh_by_name_searches_by_name_and_keeps_identity_untouched(): void
    {
        $gateway = (new FakeSourceGateway())->respond('obras', Fixtures::load('obras_list'));
        $repo = new InMemoryObraRepository();

        (new RefreshObraByName($gateway, $repo))->handle(5, 'MEJORAMIENTO');

        $this->assertSame(['cboNom' => 5, 'txtNom' => 'MEJORAMIENTO'], $gateway->calls[0]['params']);
        $this->assertArrayNotHasKey('nombre_inversion', $repo->mapped[5]['columns']);
        $this->assertSame([], $repo->mapped[5]['catalogs']);
    }

    public function test_refreshes_fail_loudly_without_upstream_data(): void
    {
        $repo = new InMemoryObraRepository();

        foreach ([fn () => (new RefreshObraFromSsi(new FakeSourceGateway(), $repo))->handle(5, 1), fn () => (new RefreshObraByName(new FakeSourceGateway(), $repo))->handle(5, 'x')] as $run) {
            try {
                $run();
                $this->fail('expected ScrapeFailed');
            } catch (ScrapeFailed $e) {
                $this->assertStringContainsString('Error al obtener datos', $e->getMessage());
            }
        }
        $this->assertSame([], $repo->refreshed);
    }
}
