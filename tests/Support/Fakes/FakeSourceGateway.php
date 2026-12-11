<?php

namespace Tests\Support\Fakes;

use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Source;

final class FakeSourceGateway implements SourceGateway
{
    /** @var array<string, array|string|null|\Throwable> */
    private array $responses = [];

    /** @var list<array{source:string, url:string, params:array}> */
    public array $calls = [];

    public function respond(string $sourceName, array|string|null|\Throwable $response): self
    {
        $this->responses[$sourceName] = $response;

        return $this;
    }

    /** @var array<string, list<array|string|null|\Throwable>> consumed one per call, before the fixed response */
    private array $sequences = [];

    public function respondInSequence(string $sourceName, array $responses): self
    {
        $this->sequences[$sourceName] = $responses;

        return $this;
    }

    public function fetch(Source $source, array $params = []): array|string|null
    {
        $this->calls[] = ['source' => $source->name, 'url' => $source->url, 'params' => $params];
        $response = isset($this->sequences[$source->name]) && $this->sequences[$source->name] !== []
            ? array_shift($this->sequences[$source->name])
            : ($this->responses[$source->name] ?? null);

        if ($response instanceof \Throwable) {
            throw $response;
        }

        return $response;
    }
}
