<?php

namespace Tests\Integration\Reporting;

use App\Mail\NotifyError;
use App\Scraping\Application\Port\FailureReporter;
use Illuminate\Support\Facades\Mail;
use Tests\Support\AssertsReporting;
use Tests\TestCase;

class LaravelFailureReporterTest extends TestCase
{
    use AssertsReporting;

    public function test_report_writes_one_critical_entry_with_the_message(): void
    {
        $this->expectCriticalLog('algo fallo');

        app(FailureReporter::class)->report(new \RuntimeException('algo fallo'));
    }

    public function test_report_accepts_any_throwable_not_only_exceptions(): void
    {
        $this->expectCriticalLog('type error');

        app(FailureReporter::class)->report(new \TypeError('type error'));
    }

    public function test_report_and_notify_mails_support_with_fixed_subject_and_failure_as_body(): void
    {
        Mail::fake();
        $this->expectCriticalLog('algo fallo');

        app(FailureReporter::class)->reportAndNotify(new \RuntimeException('algo fallo'));

        Mail::assertSent(NotifyError::class, fn (NotifyError $m) => $m->hasTo('soporteapps@regionloreto.gob.pe')
            && $m->message === 'Fallo en visoobra al obtener datos'
            && $m->data === 'algo fallo');
    }

    public function test_notification_is_rate_limited_to_three_per_window(): void
    {
        Mail::fake();
        $reporter = app(FailureReporter::class);

        foreach (range(1, 5) as $i) {
            $reporter->reportAndNotify(new \RuntimeException("fallo $i"));
        }

        Mail::assertSent(NotifyError::class, 3);
    }
}
