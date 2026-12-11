<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsScrapeFailures;
use App\Scraping\Application\UseCase\ImportObrasFromSheet;
use App\Scraping\Application\UseCase\SyncMode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessFromExcel implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ReportsScrapeFailures;

    public function __construct(public array $data, public string $method, public string $name)
    {
    }

    public function handle(ImportObrasFromSheet $import): void
    {
        $this->guarded(fn () => $import->handle($this->data, SyncMode::parse($this->method), $this->name));
    }

    public function tags(): array
    {
        return ['Process_obra_excel'];
    }
}
