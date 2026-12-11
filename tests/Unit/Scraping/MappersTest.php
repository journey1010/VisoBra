<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Domain\Mapping\ContratacionMapper;
use App\Scraping\Domain\Mapping\FotoMapper;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

class MappersTest extends TestCase
{
    public function test_contratacion_for_store_keeps_all_seven_fields_with_nulls_for_missing(): void
    {
        $result = ContratacionMapper::forStore([['NUM_CONTRATO' => 'A'], Fixtures::load('contrataciones')[0]]);

        $this->assertSame([0, 1], array_keys($result));
        $this->assertCount(7, $result[0]);
        $this->assertSame('A', $result[0]['NUM_CONTRATO']);
        $this->assertNull($result[0]['MTO_TOTAL']);
        $this->assertSame('CT-001', $result[1]['NUM_CONTRATO']);
    }

    public function test_contratacion_for_update_drops_null_fields_and_empty_records_and_reindexes(): void
    {
        $result = ContratacionMapper::forUpdate([
            ['NUM_CONTRATO' => null, 'URL_CONTRATO' => null],
            ['NUM_CONTRATO' => 'B', 'URL_CONTRATO' => null, 'MTO_TOTAL' => 0],
            ['OTRO' => 'ignorado'],
        ]);

        $this->assertSame([['NUM_CONTRATO' => 'B', 'MTO_TOTAL' => 0]], $result);
    }

    public function test_fotos_keep_only_real_paths_per_record_and_skip_records_without_photos(): void
    {
        $none = ['RUTA_FOTO' => 'No se encontraron fotos.', 'RUTA_FOTO_2' => null, 'RUTA_FOTO_3' => 'No se encontraron fotos.', 'RUTA_FOTO_4' => null];

        $this->assertSame(
            [['https://example.test/f1.jpg', 'https://example.test/f2.jpg']],
            FotoMapper::groups([$none, Fixtures::load('fotos')[0]])
        );
        $this->assertSame([], FotoMapper::groups([$none]));
    }
}
