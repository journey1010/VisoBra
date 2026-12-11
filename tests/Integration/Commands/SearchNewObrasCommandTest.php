<?php

namespace Tests\Integration\Commands;

use App\Jobs\ProccessFotos;
use App\Jobs\ProcessContrataciones;
use App\Jobs\ProcessGeobra;
use App\Mail\NotifyError;
use App\Models\Contrataciones;
use App\Models\Metadata;
use App\Models\Obras;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AssertsReporting;
use Tests\Support\Fixtures;
use Tests\Support\ReadsJobs;
use Tests\Support\SeedsData;
use Tests\TestCase;

class SearchNewObrasCommandTest extends TestCase
{
    use RefreshDatabase, SeedsData, AssertsReporting, ReadsJobs;

    private function metadata(int $rows): void
    {
        Metadata::create(['pages_size' => 1, 'total_rows' => $rows, 'total_pages' => $rows, 'endpoint_name' => 'obras_endpoint']);
    }

    public function test_new_obras_are_stored_and_follow_up_jobs_are_dispatched(): void
    {
        Queue::fake();
        $this->metadata(0);
        Http::fake(['*' => Http::response(Fixtures::load('obras_list'), 200)]);
        $this->expectNoCriticalLog();

        $this->artisan('app:search-new-obras')->assertSuccessful();

        $this->assertSame(2, Obras::count());
        $first = Obras::where('codigo_unico_inversion', '2192666')->firstOrFail();

        Queue::assertPushed(ProcessGeobra::class, 2);
        Queue::assertPushed(ProcessGeobra::class, fn ($j) => $this->prop($j, 'id') === $first->id && $this->prop($j, 'codeUnique') === 2192666);
        Queue::assertPushed(ProcessContrataciones::class, 2);
        Queue::assertPushed(ProcessContrataciones::class, fn ($j) => $j->id === $first->id && $j->codigoSnip === 294474 && $j->method === 'store');
        Queue::assertPushed(ProccessFotos::class, 2);
        Queue::assertPushed(ProccessFotos::class, fn ($j) => $this->prop($j, 'id') === $first->id
            && $this->prop($j, 'codigoInversion') === 2192666
            && $this->prop($j, 'method') === 'store');
        $this->assertSame(2, Metadata::where('endpoint_name', 'obras_endpoint')->value('total_rows'));
    }

    public function test_second_request_asks_for_page_one_sized_to_the_new_rows(): void
    {
        Queue::fake();
        $this->metadata(0);
        Http::fake(['*' => Http::response(Fixtures::load('obras_list'), 200)]);

        $this->artisan('app:search-new-obras');

        Http::assertSentCount(2);
        $requests = Http::recorded()->map(fn ($pair) => $pair[0]->data())->values();
        $this->assertSame(1, $requests[0]['PageSize']);
        $this->assertSame(1, $requests[0]['PageIndex']);
        $this->assertSame(2, $requests[1]['PageSize']);
        $this->assertSame(1, $requests[1]['PageIndex']);
    }

    public function test_no_new_rows_means_no_second_request_and_no_jobs(): void
    {
        Queue::fake();
        $this->metadata(2);
        Http::fake(['*' => Http::response(Fixtures::load('obras_list'), 200)]);
        $this->expectNoCriticalLog();

        $this->artisan('app:search-new-obras')->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertSame(0, Obras::count());
        Queue::assertNothingPushed();
    }

    public function test_missing_metadata_notifies_support_and_logs(): void
    {
        Queue::fake();
        Mail::fake();
        Http::fake(['*' => Http::response(Fixtures::load('obras_list'), 200)]);
        $this->expectCriticalLog('metadatos');

        $this->artisan('app:search-new-obras')->assertSuccessful();

        Mail::assertSent(NotifyError::class, fn (NotifyError $m) => $m->hasTo('soporteapps@regionloreto.gob.pe')
            && $m->message === 'Fallo en visoobra al obtener datos'
            && str_contains($m->data, 'No hay registro de metadatos'));
        Queue::assertNothingPushed();
    }

    public function test_invalid_upstream_response_notifies_and_logs(): void
    {
        Queue::fake();
        Mail::fake();
        $this->metadata(0);
        Http::fake(['*' => Http::response([], 200)]);
        $this->expectCriticalLog();

        $this->artisan('app:search-new-obras')->assertSuccessful();

        Mail::assertSent(NotifyError::class, 1);
        $this->assertSame(0, Obras::count());
    }

    public function test_a_shrunken_upstream_total_is_remembered_without_scraping(): void
    {
        Queue::fake();
        $this->metadata(10);
        Http::fake(['*' => Http::response(Fixtures::load('obras_list'), 200)]);
        $this->expectNoCriticalLog();

        $this->artisan('app:search-new-obras')->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertSame(2, Metadata::where('endpoint_name', 'obras_endpoint')->value('total_rows'));
        Queue::assertNothingPushed();
    }
}
