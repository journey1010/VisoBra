<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\SeedsData;
use Tests\TestCase;

class UbigeoApiTest extends TestCase
{
    use RefreshDatabase, SeedsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLoreto();
        DB::table('departments')->insert(['id' => 1, 'name' => 'Amazonas']);
        DB::table('provinces')->insert(['id' => 101, 'name' => 'Chachapoyas', 'department_id' => 1]);
        DB::table('districts')->insert(['id' => 10101, 'name' => 'Chachapoyas', 'province_id' => 101, 'department_id' => 1]);
    }

    public function test_departments_lists_all_by_default(): void
    {
        $response = $this->getJson('/api/ubigeo/departments')->assertOk();

        $this->assertEqualsCanonicalizing(['Loreto', 'Amazonas'], array_column($response->json('items'), 'name'));
    }

    public function test_departments_by_name_or_id_return_a_single_object(): void
    {
        $this->getJson('/api/ubigeo/departments?name=lore')->assertOk()->assertJsonPath('items.id', 16)->assertJsonPath('items.name', 'Loreto');
        $this->getJson('/api/ubigeo/departments?id=1')->assertOk()->assertJsonPath('items.name', 'Amazonas');
    }

    public function test_provinces_by_department_name_or_id(): void
    {
        $this->getJson('/api/ubigeo/province?name=loreto')->assertOk()
            ->assertExactJson(['items' => [['id' => 1601, 'name' => 'MAYNAS']]]);
        $response = $this->getJson('/api/ubigeo/province?id=16')->assertOk();
        $this->assertSame('MAYNAS', $response->json('items.0.name'));
        $this->assertCount(2, $this->getJson('/api/ubigeo/province')->json('items'));
    }

    public function test_districts_by_province_name_or_id(): void
    {
        $this->getJson('/api/ubigeo/districts?name=maynas')->assertOk()->assertExactJson([
            'items' => [['id' => 160101, 'name' => 'IQUITOS']],
        ]);
        $this->assertSame('IQUITOS', $this->getJson('/api/ubigeo/districts?id=1601')->json('items.0.name'));
        $this->assertCount(2, $this->getJson('/api/ubigeo/districts')->json('items'));
    }

    public function test_validation(): void
    {
        $this->getJson('/api/ubigeo/departments?id=abc')->assertStatus(422)->assertJsonStructure(['message']);
        $this->getJson('/api/ubigeo/province?id=abc')->assertStatus(422);
        $this->getJson('/api/ubigeo/districts?id=abc')->assertStatus(422);
    }
}
