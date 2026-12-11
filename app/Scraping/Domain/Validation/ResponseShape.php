<?php

namespace App\Scraping\Domain\Validation;

use App\Scraping\Domain\Source;

final class ResponseShape
{
    public static function matches(Source $source, mixed $data): bool
    {
        if (!is_array($data) || $data === [] || $source->recordPath === null) {
            return false;
        }

        $record = $data;
        foreach (explode('.', $source->recordPath) as $segment) {
            if (!is_array($record) || !array_key_exists($segment, $record)) {
                return false;
            }
            $record = $record[$segment];
        }

        if (!is_array($record)) {
            return false;
        }

        foreach ($source->expectedKeys as $key) {
            if (!array_key_exists($key, $record)) {
                return false;
            }
        }

        return true;
    }

    /** Accepts the media type with or without the "application/" prefix, ignoring parameters such as charset. */
    public static function matchesMediaType(Source $source, ?string $contentType): bool
    {
        if ($contentType === null || $contentType === '') {
            return false;
        }

        $mediaType = strtolower(trim(explode(';', $contentType)[0]));
        $mediaType = preg_replace('#^application/#', '', $mediaType);

        return in_array($mediaType, $source->expectedKeys, true);
    }
}
