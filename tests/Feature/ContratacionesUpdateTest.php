<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Contrataciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\ContratacionesEndpoint;
use App\Services\HttpClient; // Asegura que este cliente maneje peticiones reales

class ContratacionesUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Instancia real del HttpClient
        $httpClient = new HttpClient();
        $this->service = new ContratacionesEndpoint($httpClient);
    }

    public function test_fetch_y_actualiza_contrataciones()
    {
        $id = 294474;
        $params = ['id' => $id, 'vers' => 'v2'];
        
        // Cambiar los parámetros para hacer la petición real
        $this->service->changeParams($params);
        $data = $this->service->fetchValidateResponse();
        
        $this->assertNotNull($data, 'La respuesta del endpoint no debe ser nula');
        
        // Actualizar con los datos obtenidos
        $this->service->update($id, $data);

        // Verificar que los datos se guardaron
        $this->assertDatabaseHas('contrataciones', ['obra_id' => $id]);
        $contratacion = Contrataciones::where('obra_id', $id)->first();
        
        $this->assertNotNull($contratacion, 'El registro debe existir en la base de datos');
        $this->assertIsArray($contratacion->contrataciones);
    }
}