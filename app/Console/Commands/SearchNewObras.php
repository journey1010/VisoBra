<?php

namespace App\Console\Commands;

use App\Jobs\ProccessFotos;
use App\Jobs\ProcessContrataciones;
use App\Jobs\ProcessGeobra;
use App\Scraping\Application\Port\FailureReporter;
use App\Scraping\Application\UseCase\DiscoverNewObras;
use Illuminate\Console\Command;

class SearchNewObras extends Command
{
    protected $signature = 'app:search-new-obras';

    protected $description = 'Comando encargado de buscar nuevas obras para ser agredada a la base de datos';

    public function handle(DiscoverNewObras $discover, FailureReporter $failures)
    {
        try {
            foreach ($discover->handle() as $obra) {
                ProcessGeobra::dispatch($obra['id'], $obra['cui']);
                ProcessContrataciones::dispatch($obra['id'], $obra['snip'], 'store');
                ProccessFotos::dispatch($obra['id'], $obra['cui'], 'store');
            }
        } catch (\Exception $e) {
            $failures->reportAndNotify($e);
        }
    }
}
