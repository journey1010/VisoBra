<?php

namespace App\Console\Commands;

use App\Models\Obras;
use Illuminate\Console\Command;
use App\Services\ContratacionesEndpoint;
use App\Services\Reporting;
use App\Services\HttpClient;

class Contrataciones extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:contrataciones {snip}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update contratacion';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $snip = $this->argument('snip');
        try{
            $obras = Obras::where('codigo_snip', '=', $snip)->first();
            if(!$obras){
                $this->info("No se encontro esta obra");
                return;
            }
            $contrataciones  = new ContratacionesEndpoint(new HttpClient());
            $contrataciones->configureHttpClient();
            $contrataciones->changeParams(['id' => $snip]);
            $response = $contrataciones->fetchValidateResponse();
            if($response === null){
                $this->info("Esta obra no tiene contrataciones");
                return;
            }

            $response['obra_id'] = $obras->id;
            $contrataciones->update($obras->id, $response);

            

        }catch(\Exception $e){
            Reporting::loggin($e, 100);
        }
    }
}