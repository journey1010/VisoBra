<?php

namespace App\Services\Contracts;

interface ScrapingEndpoint
{
    public function configureHttpClient(?int $retry = 3, ?int $sleep = 100, ?int $timeout = 30): void;

    public function changeParams(array $params): void;

    public function fetchValidateResponse(): array|string|null;

    public function validateFormat(array $data): bool;

    public function getUrl(): string;

    public function getMethod(): string;

    public function getParams(): array;

    /** Keys the upstream response must contain (Excel: accepted content types). */
    public function getExpectedKeys(): array;
}
