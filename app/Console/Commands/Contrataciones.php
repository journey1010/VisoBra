<?php

namespace App\Console\Commands;

use App\Scraping\Application\Port\FailureReporter;
use App\Scraping\Application\Port\ObraRepository;
use App\Scraping\Application\UseCase\SyncContrataciones;
use App\Scraping\Application\UseCase\SyncMode;
use Illuminate\Console\Command;

class Contrataciones extends Command
{
    protected $signature = 'app:contrataciones {snip}';

    protected $description = 'Update contratacion';

    public function handle(ObraRepository $obras, SyncContrataciones $sync, FailureReporter $failures)
    {
        $snip = $this->argument('snip');

        try {
            $obraId = $obras->findIdBySnip($snip);
            if ($obraId === null) {
                $this->info('No se encontro esta obra');
                return;
            }

            if (!$sync->handle($obraId, $snip, SyncMode::Update)) {
                $this->info('Esta obra no tiene contrataciones');
            }
        } catch (\Exception $e) {
            $failures->report($e);
        }
    }
}
