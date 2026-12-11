<?php

namespace Tests\Integration\Commands;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public static function scheduled(): array
    {
        return [
            'horizon snapshot' => ['horizon:snapshot', '*/5 * * * *', 'UTC'],
            'search new obras' => ['app:search-new-obras', '0 0 * * 0', 'America/Lima'],
            'update contrataciones' => ['app:update-contrataciones', '0 1 * * 1', 'America/Lima'],
            'update fotos' => ['app:update-fotos', '0 1 * * 1', 'America/Lima'],
            'update obra' => ['app:update-obra', '0 1 * * 1', 'America/Lima'],
            'clean logs' => ['app:clean-logs', '0 1 * * 3', 'America/Lima'],
            'process excel' => ['app:process-excel', '0 1 * * 4', 'America/Lima'],
            'process ofi mef' => ['app:process-ofi-mef', '0 4 * * 4', 'America/Lima'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('scheduled')]
    public function test_command_is_scheduled_with_expected_cadence(string $command, string $expression, string $timezone): void
    {
        Artisan::call('schedule:list');
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, $command . ' ') || str_ends_with($e->command, $command));

        $this->assertCount(1, $events, "$command is not scheduled exactly once");
        $event = $events->first();
        $this->assertSame($expression, $event->expression);
        $this->assertEquals($timezone, $event->timezone);
    }

    public function test_nothing_else_is_scheduled(): void
    {
        Artisan::call('schedule:list');

        $this->assertCount(count(self::scheduled()), app(Schedule::class)->events());
    }
}
