<?php

namespace App\Providers;

use App\Scraping\Application\Port\FailureReporter;
use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\Port\ScrapeCursor;
use App\Scraping\Application\Port\SheetReader;
use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Infrastructure\EloquentObraRepository;
use App\Scraping\Infrastructure\EloquentScrapeCursor;
use App\Scraping\Infrastructure\HttpSourceGateway;
use App\Scraping\Infrastructure\LaravelFailureReporter;
use App\Scraping\Infrastructure\SpatieSheetReader;
use Illuminate\Support\ServiceProvider;

class ScrapingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SourceGateway::class, HttpSourceGateway::class);
        $this->app->bind(ObraRepository::class, EloquentObraRepository::class);
        $this->app->bind(ScrapeCursor::class, EloquentScrapeCursor::class);
        $this->app->bind(SheetReader::class, SpatieSheetReader::class);
        $this->app->bind(FailureReporter::class, LaravelFailureReporter::class);
    }
}
