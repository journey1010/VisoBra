<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Application\UseCase\SyncContrataciones;
use App\Scraping\Application\UseCase\SyncFotos;
use App\Scraping\Application\UseCase\SyncMode;
use App\Scraping\Domain\Exception\ScrapeFailed;
use App\Scraping\Domain\Exception\SourceUnavailable;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fakes\FakeSourceGateway;
use Tests\Support\Fakes\InMemoryObraRepository;
use Tests\Support\Fixtures;

class SyncUseCasesTest extends TestCase
{
    public function test_contrataciones_store_fetches_by_snip_and_stores_every_field(): void
    {
        $gateway = (new FakeSourceGateway())->respond('contrataciones', Fixtures::load('contrataciones'));
        $repo = new InMemoryObraRepository();

        $applied = (new SyncContrataciones($gateway, $repo))->handle(7, 294474, SyncMode::Store);

        $this->assertTrue($applied);
        $this->assertSame([['source' => 'contrataciones', 'params' => ['id' => 294474]]], array_map(fn ($c) => ['source' => $c['source'], 'params' => $c['params']], $gateway->calls));
        $this->assertCount(2, $repo->contrataciones[7]);
        $this->assertSame('CT-002', $repo->contrataciones[7][1]['NUM_CONTRATO']);
    }

    public function test_contrataciones_update_replaces_and_reports_false_without_upstream_data(): void
    {
        $gateway = (new FakeSourceGateway())->respond('contrataciones', null);
        $repo = new InMemoryObraRepository();
        $repo->contrataciones[7] = [['NUM_CONTRATO' => 'VIEJO']];

        $this->assertFalse((new SyncContrataciones($gateway, $repo))->handle(7, 1, SyncMode::Update));
        $this->assertSame('VIEJO', $repo->contrataciones[7][0]['NUM_CONTRATO']);
    }

    public function test_fotos_store_and_update_use_cui_and_filter_missing_photos(): void
    {
        $gateway = (new FakeSourceGateway())->respond('fotos', Fixtures::load('fotos'));
        $repo = new InMemoryObraRepository();

        $this->assertTrue((new SyncFotos($gateway, $repo))->handle(3, 2192666, SyncMode::Store));

        $this->assertSame([['https://example.test/f1.jpg', 'https://example.test/f2.jpg']], $repo->fotos[3]);
        $this->assertSame(2192666, $gateway->calls[0]['params']['id']);
    }

    public function test_fotos_update_with_no_photos_overwrites_existing_with_an_empty_list(): void
    {
        $gateway = (new FakeSourceGateway())->respond('fotos', [[
            'RUTA_FOTO' => 'No se encontraron fotos.', 'RUTA_FOTO_2' => null, 'RUTA_FOTO_3' => null, 'RUTA_FOTO_4' => null,
        ]]);
        $repo = new InMemoryObraRepository();
        $repo->fotos[3] = [['https://old.test/x.jpg']];

        (new SyncFotos($gateway, $repo))->handle(3, 1, SyncMode::Update);

        $this->assertSame([], $repo->fotos[3]);
    }

    public function test_source_failures_propagate_to_the_caller(): void
    {
        $gateway = (new FakeSourceGateway())->respond('fotos', new SourceUnavailable('down'));

        $this->expectException(SourceUnavailable::class);
        (new SyncFotos($gateway, new InMemoryObraRepository()))->handle(1, 1, SyncMode::Store);
    }

    public function test_sync_mode_parse_is_case_insensitive_and_rejects_unknown_values(): void
    {
        $this->assertSame(SyncMode::Store, SyncMode::parse('STORE'));
        $this->assertSame(SyncMode::Update, SyncMode::parse('Update'));

        $this->expectException(ScrapeFailed::class);
        $this->expectExceptionMessage('Metodo no encontrado');
        SyncMode::parse('delete');
    }
}
