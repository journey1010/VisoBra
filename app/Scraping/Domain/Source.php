<?php

namespace App\Scraping\Domain;

final class Source
{
    /**
     * @param array<string, mixed> $params      default request parameters
     * @param list<string>         $expectedKeys keys the sample record must carry (binary: accepted media types)
     * @param string|null          $recordPath  dot path to the sample record inside a JSON response
     * @param array<string,string> $fieldMap    response key => obras column (obras sources only)
     */
    public function __construct(
        public readonly string $name,
        public readonly string $url,
        public readonly string $method,
        public readonly array $params,
        public readonly array $expectedKeys,
        public readonly ?string $recordPath = null,
        public readonly bool $binary = false,
        public readonly array $fieldMap = [],
        public readonly int $retries = 3,
        public readonly int $sleepMs = 100,
        public readonly int $timeoutSec = 30,
    ) {
    }
}
