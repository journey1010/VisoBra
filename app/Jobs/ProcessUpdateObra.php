<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsScrapeFailures;
use App\Scraping\Application\UseCase\RefreshObraByName;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessUpdateObra implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ReportsScrapeFailures;

    private $nombreInversion;
    private $id;

    public function __construct(int $id, string $nombreInversion)
    {
        $this->id = $id;
        $this->nombreInversion = $nombreInversion;
    }

    public function handle(RefreshObraByName $refresh): void
    {
        $this->guarded(fn () => $refresh->handle($this->id, $this->nombreInversion));
    }

    public function tags(): array
    {
        return ['Process_obra_update'];
    }
}
