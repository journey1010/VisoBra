<?php

namespace App\Scraping\Infrastructure;

use App\Scraping\Application\Port\FailureReporter;
use App\Services\Mailer;
use App\Services\Notify;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

final class LaravelFailureReporter implements FailureReporter
{
    private const MAX_LOGS_PER_MINUTE = 100;

    public function report(\Throwable $failure): void
    {
        $className = get_class($failure);

        RateLimiter::attempt($className, self::MAX_LOGS_PER_MINUTE, function () use ($failure, $className) {
            Log::build([
                'driver' => 'single',
                'path' => storage_path("logs/$className.log"),
            ])->critical($failure->getMessage());
        });
    }

    public function reportAndNotify(\Throwable $failure): void
    {
        $notifier = new Notify(new Mailer());
        $notifier->configLimiter(3, 'scraping-failure');
        $notifier->clientNotify(
            config('scraping.support_email'),
            'Fallo en visoobra al obtener datos',
            $failure->getMessage()
        );

        $this->report($failure);
    }
}
