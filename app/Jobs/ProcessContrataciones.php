<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsScrapeFailures;
use App\Scraping\Application\UseCase\SyncContrataciones;
use App\Scraping\Application\UseCase\SyncMode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessContrataciones implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ReportsScrapeFailures;

    /** Foreign key of obra */
    public $id;
    public $codigoSnip;
    public $method;

    public function __construct(int $id, int|string $codigoSnip, string $method)
    {
        $this->id = $id;
        $this->codigoSnip = $codigoSnip;
        $this->method = strtolower($method);
    }

    public function handle(SyncContrataciones $sync): void
    {
        $this->guarded(fn () => $sync->handle($this->id, $this->codigoSnip, SyncMode::parse($this->method)));
    }

    public function tags(): array
    {
        return ['Process_obra_contrataciones'];
    }
}
