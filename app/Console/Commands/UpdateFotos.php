<?php

namespace App\Console\Commands;

use App\Jobs\ProccessFotos;
use App\Scraping\Application\Port\ObraRepository;
use Illuminate\Console\Command;

class UpdateFotos extends Command
{
    protected $signature = 'app:update-fotos';

    protected $description = 'Actualiza las fotos de las obras';

    public function handle(ObraRepository $obras)
    {
        foreach ($obras->activeIdsWithCui() as $obra) {
            ProccessFotos::dispatch($obra['id'], $obra['cui'], 'update');
        }
    }
}
