<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsScrapeFailures;
use App\Scraping\Application\UseCase\RefreshObraFromSsi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessObrasSSI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ReportsScrapeFailures;

    private $cui;
    private $id;

    public function __construct(int $id, int $cui)
    {
        $this->cui = $cui;
        $this->id = $id;
    }

    public function handle(RefreshObraFromSsi $refresh): void
    {
        $this->guarded(fn () => $refresh->handle($this->id, $this->cui));
    }
}
