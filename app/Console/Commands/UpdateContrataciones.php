<?php

namespace App\Console\Commands;

use App\Jobs\ProcessContrataciones;
use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Console\Command;

class UpdateContrataciones extends Command
{
    protected $signature = 'app:update-contrataciones';

    protected $description = 'Actualiza las contrataciones';

    public function handle(ObraRepository $obras)
    {
        foreach ($obras->idsWithSnip() as $obra) {
            ProcessContrataciones::dispatch($obra['id'], $obra['snip'], 'update');
        }
    }
}
