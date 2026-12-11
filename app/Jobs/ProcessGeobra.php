<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsScrapeFailures;
use App\Scraping\Application\UseCase\LocateObra;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessGeobra implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ReportsScrapeFailures;

    /** ID de obra, table obras */
    protected $id;
    protected $codeUnique;

    public function __construct(int $id, int $codeUnique)
    {
        $this->id = $id;
        $this->codeUnique = $codeUnique;
    }

    public function handle(LocateObra $locate): void
    {
        $this->guarded(fn () => $locate->handle($this->id, $this->codeUnique));
    }

    public function tags(): array
    {
        return ['Process_geobra'];
    }
}
