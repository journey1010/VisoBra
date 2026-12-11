<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Log;
use Mockery;

trait AssertsReporting
{
    /** Reporting::loggin must write exactly one critical entry containing $needle. */
    protected function expectCriticalLog(string $needle = ''): void
    {
        $logger = Mockery::mock();
        $logger->shouldReceive('critical')->once()
            ->with(Mockery::on(fn ($message) => str_contains((string) $message, $needle)));
        Log::partialMock()->shouldReceive('build')->once()->andReturn($logger);
    }

    protected function expectNoCriticalLog(): void
    {
        Log::partialMock()->shouldReceive('build')->never();
    }
}
