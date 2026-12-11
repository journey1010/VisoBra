<?php

namespace Tests\Live;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Hits the real MEF / Geoinvierte services. Opt-in: LIVE_TESTS=1 php artisan test --testsuite=Live */
abstract class LiveTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (!filter_var(env('LIVE_TESTS', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('Live upstream tests are opt-in (LIVE_TESTS=1).');
        }

        // MEF serves an incomplete certificate chain; LIVE_VERIFY_SSL=0 skips verification for these tests only.
        if (!filter_var(env('LIVE_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN)) {
            Http::globalOptions(['verify' => false]);
        }
    }

    protected function cui(): int
    {
        return (int) env('LIVE_CUI', 2192666);
    }

    protected function snip(): int
    {
        return (int) env('LIVE_SNIP', 294474);
    }
}
