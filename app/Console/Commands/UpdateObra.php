<?php

namespace App\Console\Commands;

use App\Jobs\ProcessUpdateObra;
use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Console\Command;

class UpdateObra extends Command
{
    protected $signature = 'app:update-obra';

    protected $description = 'Busca los registros para las obras con estado de inversion activo y las actualiza';

    public function handle(ObraRepository $obras)
    {
        foreach ($obras->activeIdsWithName() as $obra) {
            ProcessUpdateObra::dispatch($obra['id'], $obra['name']);
        }
    }
}
