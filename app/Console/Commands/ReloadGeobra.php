<?php

namespace App\Console\Commands;

use App\Jobs\ProcessGeobra;
use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Console\Command;

class ReloadGeobra extends Command
{
    protected $signature = 'app:reloadGeobra';

    protected $description = 'Command description';

    public function handle(ObraRepository $obras)
    {
        foreach ($obras->idsWithoutLocation() as $obra) {
            ProcessGeobra::dispatch($obra['id'], $obra['cui'])->delay(120);
        }
    }
}
