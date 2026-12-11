<?php

namespace Tests\Unit\Scraping;

use App\Scraping\Domain\Source;
use App\Scraping\Domain\Sources;
use App\Scraping\Domain\Validation\ResponseShape;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

class ResponseShapeTest extends TestCase
{
    public static function jsonSources(): array
    {
        return [
            'obras' => [fn () => Sources::obras(), 'obras_list'],
            'obras_ssi' => [fn () => Sources::obrasSsi(), 'obras_ssi'],
            'contrataciones' => [fn () => Sources::contrataciones(), 'contrataciones'],
            'fotos' => [fn () => Sources::fotos(), 'fotos'],
            'geobra' => [fn () => Sources::geobra(), 'geobra'],
        ];
    }

    #[DataProvider('jsonSources')]
    public function test_accepts_fixture_and_rejects_every_missing_key(\Closure $factory, string $fixture): void
    {
        /** @var Source $source */
        $source = $factory();

        $this->assertTrue(ResponseShape::matches($source, Fixtures::load($fixture)));
        foreach ($source->expectedKeys as $key) {
            $this->assertFalse(ResponseShape::matches($source, Fixtures::withoutKey($fixture, $key)), "accepted without [$key]");
        }
    }

    #[DataProvider('jsonSources')]
    public function test_rejects_empty_and_malformed_payloads_without_throwing(\Closure $factory): void
    {
        $source = $factory();

        foreach ([null, [], 'text', ['Data' => []], [[]], ['features' => []], [['x' => 1]]] as $payload) {
            $this->assertFalse(ResponseShape::matches($source, $payload));
        }
    }

    public function test_media_type_accepts_with_and_without_application_prefix_and_parameters(): void
    {
        $source = Sources::obrasExcel();
        $type = $source->expectedKeys[0];

        $this->assertTrue(ResponseShape::matchesMediaType($source, $type));
        $this->assertTrue(ResponseShape::matchesMediaType($source, 'application/' . $type));
        $this->assertTrue(ResponseShape::matchesMediaType($source, 'Application/' . $type . '; charset=utf-8'));
        $this->assertFalse(ResponseShape::matchesMediaType($source, 'text/html'));
        $this->assertFalse(ResponseShape::matchesMediaType($source, null));
    }
}
