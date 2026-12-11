<?php

namespace App\Jobs\Concerns;

use App\Scraping\Application\Port\FailureReporter;

trait ReportsScrapeFailures
{
    /** Scrape failures are reported, never retried: the next scheduled run picks the obra up again. */
    protected function guarded(callable $work): void
    {
        try {
            $work();
        } catch (\Exception $e) {
            app(FailureReporter::class)->report($e);
        }
    }
}
