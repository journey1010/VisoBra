<?php

namespace App\Scraping\Application\Port;

interface FailureReporter
{
    public function report(\Throwable $failure): void;

    /** Report and alert the support team. */
    public function reportAndNotify(\Throwable $failure): void;
}
