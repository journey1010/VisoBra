<?php

namespace App\Scraping\Domain\Exception;

/** The upstream answered, but the scrape cannot continue (bad shape, missing prerequisite, unknown mode). */
class ScrapeFailed extends \RuntimeException
{
}
