<?php

namespace Tests\Integration\Repository;

use App\Models\Metadata;
use App\Scraping\Application\Port\ScrapeCursor;
use App\Scraping\Domain\Exception\ScrapeFailed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentScrapeCursorTest extends TestCase
{
    use RefreshDatabase;

    private function cursor(): ScrapeCursor
    {
        return app(ScrapeCursor::class);
    }

    private function row(int $total): void
    {
        Metadata::create(['pages_size' => 1, 'total_rows' => $total, 'total_pages' => $total, 'endpoint_name' => 'obras_endpoint']);
    }

    public function test_requires_the_cursor_row(): void
    {
        $this->expectException(ScrapeFailed::class);
        $this->expectExceptionMessage('metadatos');
        $this->cursor()->advance('obras_endpoint', 10, 100, 10);
    }

    public function test_unchanged_total_means_nothing_new(): void
    {
        $this->row(50);

        $this->assertSame(0, $this->cursor()->advance('obras_endpoint', 1, 50, 50));
    }

    public function test_growth_returns_the_difference_and_remembers_the_new_total(): void
    {
        $this->row(50);

        $this->assertSame(7, $this->cursor()->advance('obras_endpoint', 1, 57, 57));

        $meta = Metadata::where('endpoint_name', 'obras_endpoint')->firstOrFail();
        $this->assertSame([57, 57], [$meta->total_rows, $meta->total_pages]);
    }

    public function test_a_shrunken_total_is_remembered_but_reports_nothing_new(): void
    {
        $this->row(50);

        $this->assertSame(0, $this->cursor()->advance('obras_endpoint', 1, 40, 40));
        $this->assertSame(40, Metadata::where('endpoint_name', 'obras_endpoint')->value('total_rows'));
    }
}
