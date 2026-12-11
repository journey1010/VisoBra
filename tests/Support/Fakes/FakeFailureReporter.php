<?php

namespace Tests\Support\Fakes;

use App\Scraping\Application\Port\FailureReporter;

final class FakeFailureReporter implements FailureReporter
{
    /** @var list<\Throwable> */
    public array $reported = [];

    /** @var list<\Throwable> */
    public array $notified = [];

    public function report(\Throwable $failure): void
    {
        $this->reported[] = $failure;
    }

    public function reportAndNotify(\Throwable $failure): void
    {
        $this->notified[] = $failure;
        $this->reported[] = $failure;
    }
}
