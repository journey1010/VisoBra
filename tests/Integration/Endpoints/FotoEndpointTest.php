<?php

namespace Tests\Integration\Endpoints;

use App\Exceptions\DataHandlerException;
use App\Models\Fotos;
use App\Services\FotoEndpoint;
use App\Services\HttpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class FotoEndpointTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    private function endpoint(): FotoEndpoint
    {
        return new FotoEndpoint(new HttpClient());
    }

    private function noPhotos(): array
    {
        return [[
            'RUTA_FOTO' => 'No se encontraron fotos.',
            'RUTA_FOTO_2' => null,
            'RUTA_FOTO_3' => 'No se encontraron fotos.',
            'RUTA_FOTO_4' => null,
        ]];
    }

    public function test_store_requires_obra_id(): void
    {
        $this->expectException(DataHandlerException::class);
        $this->endpoint()->store(Fixtures::load('fotos'));
    }

    public function test_store_keeps_only_real_photo_paths(): void
    {
        $obra = $this->makeObra();
        $data = Fixtures::load('fotos');
        $data['obra_id'] = $obra->id;

        $this->endpoint()->store($data);

        $this->assertSame(
            [['https://example.test/f1.jpg', 'https://example.test/f2.jpg']],
            Fotos::where('obra_id', $obra->id)->firstOrFail()->files_path
        );
    }

    public function test_store_skips_row_when_upstream_has_no_photos(): void
    {
        $obra = $this->makeObra();
        $data = $this->noPhotos();
        $data['obra_id'] = $obra->id;

        $this->endpoint()->store($data);

        $this->assertSame(0, Fotos::count());
    }

    public function test_update_replaces_existing_paths(): void
    {
        $obra = $this->makeObra();
        Fotos::create(['obra_id' => $obra->id, 'files_path' => [['https://old.test/x.jpg']]]);

        $this->endpoint()->update($obra->id, Fixtures::load('fotos'));

        $this->assertSame(1, Fotos::where('obra_id', $obra->id)->count());
        $this->assertSame(
            [['https://example.test/f1.jpg', 'https://example.test/f2.jpg']],
            Fotos::where('obra_id', $obra->id)->first()->files_path
        );
    }

    public function test_update_creates_row_when_missing_and_obra_id_present(): void
    {
        $obra = $this->makeObra();
        $data = Fixtures::load('fotos');
        $data['obra_id'] = $obra->id;

        $this->endpoint()->update($obra->id, $data);

        $this->assertSame(1, Fotos::where('obra_id', $obra->id)->count());
    }

    public function test_update_pinned_overwrites_existing_with_empty_list_when_upstream_has_no_photos(): void
    {
        $obra = $this->makeObra();
        Fotos::create(['obra_id' => $obra->id, 'files_path' => [['https://old.test/x.jpg']]]);

        $this->endpoint()->update($obra->id, $this->noPhotos());

        $this->assertSame([], Fotos::where('obra_id', $obra->id)->first()->files_path);
    }
}
