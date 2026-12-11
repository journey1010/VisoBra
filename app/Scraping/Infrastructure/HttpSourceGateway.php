<?php

namespace App\Scraping\Infrastructure;

use App\Scraping\Application\Port\SourceGateway;
use App\Scraping\Domain\Exception\SourceUnavailable;
use App\Scraping\Domain\Source;
use App\Scraping\Domain\Validation\ResponseShape;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class HttpSourceGateway implements SourceGateway
{
    public function fetch(Source $source, array $params = []): array|string|null
    {
        $response = $this->send($source, array_merge($source->params, $params));

        if ($source->binary) {
            return ResponseShape::matchesMediaType($source, $response->header('Content-Type'))
                ? $response->body()
                : null;
        }

        $data = json_decode($response->body(), true);

        return ResponseShape::matches($source, $data) ? $data : null;
    }

    private function send(Source $source, array $data): Response
    {
        $request = Http::retry($source->retries, $source->sleepMs, throw: false)->timeout($source->timeoutSec);

        try {
            $response = match (strtoupper($source->method)) {
                'GET' => $request->get($source->url, $data),
                'POST' => $request->post($source->url, $data),
                default => throw new \InvalidArgumentException("Unsupported method [{$source->method}] for source [{$source->name}]"),
            };
        } catch (ConnectionException|RequestException $e) {
            throw new SourceUnavailable("Source [{$source->name}] unreachable: " . $e->getMessage(), 0, $e);
        }

        if (!$response->successful()) {
            throw new SourceUnavailable("HTTP request failed with status code: {$response->status()} (source [{$source->name}])");
        }

        return $response;
    }
}
