<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\SeedsData;
use Tests\TestCase;

/** InnoDB FULLTEXT only sees committed rows, so this class cannot use RefreshDatabase's wrapping transaction. */
class ObrasFulltextApiTest extends TestCase
{
    use DatabaseMigrations, SeedsData;

    public function test_name_search_uses_fulltext_relevance_and_fixed_page_size(): void
    {
        $this->seedPortfolio();

        $response = $this->getJson('/api/obras/search?nombreObra=CARRETERA&itemsPerPage=1')->assertOk();

        $response->assertJsonPath('total_items', 1);
        $this->assertSame('MEJORAMIENTO DE CARRETERA', $response->json('items.0.nombreInversion'));
        $this->assertGreaterThan(0, $response->json('items.0.relevancia'));
    }

    public function test_name_search_without_matches_returns_404(): void
    {
        $this->seedPortfolio();

        $this->getJson('/api/obras/search?nombreObra=INEXISTENTEXYZ')->assertNotFound();
    }
}
