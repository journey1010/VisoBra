<?php

namespace App\Console\Commands;

use App\Jobs\FixUbication;
use App\Jobs\ProcessObrasSSI;
use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Console\Command;

class ProcessOfiMef extends Command
{
    protected $signature = 'app:process-ofi-mef';

    protected $description = 'processa ObrasSsiEndpoint';

    public function handle(ObraRepository $obras)
    {
        foreach ($obras->idsForSsiRefresh() as $obra) {
            ProcessObrasSSI::dispatch($obra['id'], $obra['cui']);
        }

        FixUbication::dispatch()->delay(3600);
    }
}
