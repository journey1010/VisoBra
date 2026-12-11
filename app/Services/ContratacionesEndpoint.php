<?php

namespace App\Services;

use App\Services\Contracts\DataHandler;
use App\Services\Contracts\ScrapingEndpoint;
use App\Exceptions\DataHandlerException;
use Exception;
use App\Models\Contrataciones;
use App\Models\Obras;

class ContratacionesEndpoint implements DataHandler, ScrapingEndpoint
{
    public $url = 'https://ofi5.mef.gob.pe/inviertews/DashboardSeace/traeContrSeaceSSI';

    /**Utilizar para el id(codigo snip de la obra) para buscar sus contrataciones */
    public $params = [
        'id'  => 1,
        'vers' => 'v2'
    ];
    public $method = 'post';
    public $headers = [];
    public $http; 

    protected $dataHoped = [
        'FEC_CONVOCATORIA',
        'NUM_CONTRATO',
        'DES_PROCESO',
        'FEC_SUSCRIPCION',
        'NOM_CONTRATISTA',
        'URL_CONTRATO',
        'MTO_TOTAL'
    ];

    public function __construct($http)
    {
        $this->http = $http;
    }
    /**
     * Change params of endpoint to fetch
     */
    public function changeParams(array $data): void
    {
        foreach($data as $key => $value){
            $this->params[$key] = $value;
        }
    }


    public function getUrl(): string
    {
        return $this->url;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getParams(): array
    {
        return $this->params;
    }

    public function getExpectedKeys(): array
    {
        return $this->dataHoped;
    }

    public function configureHttpClient(?int $retry = 3, ?int $sleep=100, ?int $timeout = 30): void
    {
        $this->http->config($retry, $sleep, $timeout, $this->headers);
    }


    /**
     * fetch a endpoint (throw a DataHandlerException if failed)
     * @return array $response what is a array of data.
     * @return null is a $response has not validate format.
     */
    public function fetchValidateResponse(): ?array
    {
        $response = $this->http->makeRequest(
            $this->url,
            $this->method,
            $this->params
        );

        if ($this->validateFormat($response)) {
            return $response;
        }
        return null;
    }

    public function validateFormat(array $data): bool
    {
        try {
            if(empty($data)){
                return false;
            }
            $search = $data[0];
            foreach($this->dataHoped as $key){
                if(!array_key_exists($key, $search)){
                    return false;
                }
            }
            return true;
        }catch(Exception $e){
            throw new DataHandlerException('Fallo en validacion de datos en contrataciones endpoint:' .$e->getMessage());
        }
    }

    public function store(array $data)
    {
        $store = [];
        
        if(!array_key_exists('obra_id', $data)){
            throw new DataHandlerException('No se proporciono el id en contrataciones endpoint para insertar registro'); 
        }
    
        foreach ($data as $index => $item) {
            if($index == 'obra_id'){
                continue;
            }
            $store[$index] = [
                'FEC_CONVOCATORIA' => $item['FEC_CONVOCATORIA'],
                'NUM_CONTRATO' => $item['NUM_CONTRATO'],
                'DES_PROCESO' => $item['DES_PROCESO'],
                'FEC_SUSCRIPCION' => $item['FEC_SUSCRIPCION'],
                'NOM_CONTRATISTA' => $item['NOM_CONTRATISTA'],
                'URL_CONTRATO' => $item['URL_CONTRATO'],
                'MTO_TOTAL' => $item['MTO_TOTAL'],
            ];
        }
    
        Contrataciones::create([
            'obra_id' => $data['obra_id'],
            'contrataciones' => $store 
        ]);
    }

    public function update(int $id, array $data): void
    {
        $store = array_filter(array_map(function ($item) {
            // Eliminar claves con valores nulos
            $filteredItem = array_filter([
                'FEC_CONVOCATORIA' => $item['FEC_CONVOCATORIA'] ?? null,
                'NUM_CONTRATO' => $item['NUM_CONTRATO'] ?? null,
                'DES_PROCESO' => $item['DES_PROCESO'] ?? null,
                'FEC_SUSCRIPCION' => $item['FEC_SUSCRIPCION'] ?? null,
                'NOM_CONTRATISTA' => $item['NOM_CONTRATISTA'] ?? null,
                'URL_CONTRATO' => $item['URL_CONTRATO'] ?? null,
                'MTO_TOTAL' => $item['MTO_TOTAL'] ?? null,
            ], fn($value) => !is_null($value)); // Elimina valores nulos
            
            return !empty($filteredItem) ? $filteredItem : null; // Elimina registros vacíos
        }, $data));
    
        if (empty($store)) {
            return;
        }
    
        Contrataciones::updateOrCreate(
            ['obra_id' => $id],
            ['contrataciones' => $store]
        );
    }
    
}