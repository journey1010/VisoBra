<?php

namespace Tests\Integration\Jobs;

use App\Jobs\ProccessFotos;
use App\Models\Fotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\AssertsReporting;
use Tests\Support\Fixtures;
use Tests\Support\SeedsData;
use Tests\TestCase;

class FotosJobTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting;

    private const PHOTOS = [['https://example.test/f1.jpg', 'https://example.test/f2.jpg']];

    public function test_store_fetches_by_cui_and_saves_photos(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('fotos'), 200)]);
        $this->expectNoCriticalLog();

        (new ProccessFotos($obra->id, 2192666, 'STORE'))->handle();

        $this->assertSame(self::PHOTOS, Fotos::where('obra_id', $obra->id)->firstOrFail()->files_path);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/Dashboard/traeInformF12B_CU')
            && $r->data() == ['id' => 2192666]);
    }

    public function test_update_replaces_existing_photos(): void
    {
        $obra = $this->makeObra();
        Fotos::create(['obra_id' => $obra->id, 'files_path' => [['https://old.test/x.jpg']]]);
        Http::fake(['*' => Http::response(Fixtures::load('fotos'), 200)]);

        (new ProccessFotos($obra->id, 2192666, 'update'))->handle();

        $this->assertSame(self::PHOTOS, Fotos::where('obra_id', $obra->id)->first()->files_path);
    }

    public function test_invalid_response_is_ignored_silently(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::withoutKey('fotos', 'RUTA_FOTO_2'), 200)]);
        $this->expectNoCriticalLog();

        (new ProccessFotos($obra->id, 2192666, 'store'))->handle();

        $this->assertSame(0, Fotos::count());
    }

    public function test_unknown_method_is_logged_and_nothing_is_saved(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response(Fixtures::load('fotos'), 200)]);
        $this->expectCriticalLog('Metodo no encontrado');

        (new ProccessFotos($obra->id, 2192666, 'delete'))->handle();

        $this->assertSame(0, Fotos::count());
    }

    public function test_http_failure_is_caught_and_logged(): void
    {
        $obra = $this->makeObra();
        Http::fake(['*' => Http::response('boom', 500)]);
        $this->expectCriticalLog();

        (new ProccessFotos($obra->id, 2192666, 'store'))->handle();

        $this->assertSame(0, Fotos::count());
    }

    public function test_tags(): void
    {
        $this->assertSame(['Process_obra_fotos'], (new ProccessFotos(1, 1, 'store'))->tags());
    }
}
