<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Application\UseCase\LocateObra;
use App\Scraping\Domain\Exception\ScrapeFailed;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fakes\FakeSourceGateway;
use Tests\Support\Fakes\InMemoryObraRepository;
use Tests\Support\Fixtures;

class LocateObraTest extends TestCase
{
    private function repo(): InMemoryObraRepository
    {
        $repo = new InMemoryObraRepository();
        $repo->departments = ['Loreto'];

        return $repo;
    }

    public function test_saves_the_location_with_the_smaller_coordinate_first(): void
    {
        $gateway = (new FakeSourceGateway())->respond('geobra', Fixtures::load('geobra'));
        $repo = $this->repo();

        (new LocateObra($gateway, $repo))->handle(4, 2192666);

        $this->assertSame([-73.25, -3.75], $repo->locations[4]['coordinates']);
        $this->assertSame('IQUITOS', $repo->locations[4]['distrito']);
        $this->assertSame("UPPER(COD_UNICO) LIKE '%2192666%'", $gateway->calls[0]['params']['where']);
        $this->assertCount(1, $gateway->calls);
    }

    public function test_swaps_coordinates_given_in_the_other_order(): void
    {
        $payload = Fixtures::load('geobra');
        $payload['features'][0]['attributes']['X'] = -3.75;
        $payload['features'][0]['attributes']['Y'] = -73.25;
        $repo = $this->repo();

        (new LocateObra((new FakeSourceGateway())->respond('geobra', $payload), $repo))->handle(4, 1);

        $this->assertSame([-73.25, -3.75], $repo->locations[4]['coordinates']);
    }

    public function test_falls_back_to_layer_one_when_layer_zero_has_nothing(): void
    {
        $gateway = (new FakeSourceGateway())->respondInSequence('geobra', [null, Fixtures::load('geobra')]);
        $repo = $this->repo();

        (new LocateObra($gateway, $repo))->handle(4, 1);

        $this->assertStringEndsWith('/MapServer/0/query', $gateway->calls[0]['url']);
        $this->assertStringEndsWith('/MapServer/1/query', $gateway->calls[1]['url']);
        $this->assertArrayHasKey(4, $repo->locations);
    }

    public function test_an_unknown_department_is_skipped_never_destructive_and_ends_in_a_failure(): void
    {
        $payload = Fixtures::load('geobra');
        $payload['features'][0]['attributes']['DEPARTAMEN'] = 'NOEXISTE';
        $gateway = (new FakeSourceGateway())->respond('geobra', $payload);
        $repo = $this->repo();

        try {
            (new LocateObra($gateway, $repo))->handle(4, 1);
            $this->fail('expected ScrapeFailed');
        } catch (ScrapeFailed $e) {
            $this->assertStringContainsString('Fallo al obtener datos', $e->getMessage());
        }

        $this->assertCount(2, $gateway->calls);
        $this->assertSame([], $repo->locations);
    }

    public function test_an_existing_location_is_not_overwritten(): void
    {
        $repo = $this->repo();
        $repo->locations[4] = ['provincia' => 'ORIGINAL'];

        (new LocateObra((new FakeSourceGateway())->respond('geobra', Fixtures::load('geobra')), $repo))->handle(4, 1);

        $this->assertSame('ORIGINAL', $repo->locations[4]['provincia']);
    }
}
