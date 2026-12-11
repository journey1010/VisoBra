<?php

namespace App\Jobs;

use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FixUbication implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(ObraRepository $obras): void
    {
        $obras->correctSwappedCoordinates();
    }
}
