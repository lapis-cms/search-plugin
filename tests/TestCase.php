<?php

declare(strict_types=1);

namespace Lapis\Search\Tests;

use Lapis\Search\Search;
use Lapis\Testing\LapisTestCase;

/** The tests run on a small site (tests/site, the starter site) with this plugin installed. */
abstract class TestCase extends LapisTestCase
{
    /** The small site the tests run on. */
    protected ?string $siteRoot = __DIR__ . '/site';

    /** @return list<array{url: string, title: string, snippet: string}> */
    protected function search(string $query, ?string $locale = null): array
    {
        return $this->container->get(Search::class)->search($query, locale: $locale);
    }
}
