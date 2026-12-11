<?php

namespace App\Scraping\Domain\Exception;

/** Transport-level failure: connection error or non-2xx status after retries. */
class SourceUnavailable extends \RuntimeException
{
}
