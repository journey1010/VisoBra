<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsScrapeFailures;
use App\Scraping\Application\UseCase\SyncFotos;
use App\Scraping\Application\UseCase\SyncMode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProccessFotos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ReportsScrapeFailures;

    /** ID de obra table obra */
    private $id;
    private $codigoInversion;
    private $method;

    public function __construct(int $id, int $codigoInversion, string $method)
    {
        $this->id = $id;
        $this->codigoInversion = $codigoInversion;
        $this->method = strtolower($method);
    }

    public function handle(SyncFotos $sync): void
    {
        $this->guarded(fn () => $sync->handle($this->id, $this->codigoInversion, SyncMode::parse($this->method)));
    }

    public function tags(): array
    {
        return ['Process_obra_fotos'];
    }
}
