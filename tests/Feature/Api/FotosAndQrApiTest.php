<?php

namespace Tests\Feature\Api;

use App\Models\Fotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsData;
use Tests\TestCase;

class FotosAndQrApiTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    public function test_fotos_returns_flat_list_limited_to_items(): void
    {
        $a = $this->makeObra();
        $b = $this->makeObra();
        Fotos::create(['obra_id' => $a->id, 'files_path' => [['https://example.test/a1.jpg', 'https://example.test/a2.jpg']]]);
        Fotos::create(['obra_id' => $b->id, 'files_path' => [['https://example.test/b1.jpg']]]);

        $all = $this->getJson('/api/obras/fotos?items=10')->assertOk()->json();
        $this->assertEqualsCanonicalizing(
            ['https://example.test/a1.jpg', 'https://example.test/a2.jpg', 'https://example.test/b1.jpg'],
            $all
        );
        $this->assertCount(2, $this->getJson('/api/obras/fotos?items=2')->json());
    }

    public function test_fotos_requires_integer_items(): void
    {
        $this->getJson('/api/obras/fotos')->assertStatus(422);
        $this->getJson('/api/obras/fotos?items=abc')->assertStatus(422);
    }

    public function test_obra_qr_downloads_png_for_cui(): void
    {
        $response = $this->get('/api/obras/qr?cui=2192666&size=300')->assertOk();

        $file = $response->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith("\x89PNG", file_get_contents($file));
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=', $response->headers->get('Content-Disposition'));
        $this->assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        @unlink($file);
    }

    public function test_general_qr_downloads_png_for_url(): void
    {
        $response = $this->post('/api/general/qr', ['url' => 'https://example.test/x'])->assertOk();

        $file = $response->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith("\x89PNG", file_get_contents($file));
        @unlink($file);
    }

    public function test_qr_validation(): void
    {
        $this->getJson('/api/obras/qr')->assertStatus(422);
        $this->getJson('/api/obras/qr?cui=abc')->assertStatus(422);
        $this->postJson('/api/general/qr', ['url' => 'not-a-url'])->assertStatus(422);
        $this->postJson('/api/general/qr', [])->assertStatus(422);
        $this->postJson('/api/general/qr', ['url' => 'https://example.test', 'size' => 'big'])->assertStatus(422);
    }

    public function test_home_route_renders_welcome_view(): void
    {
        $this->get('/')->assertOk();
    }
}
