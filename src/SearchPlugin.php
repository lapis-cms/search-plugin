<?php

declare(strict_types=1);

namespace Lapis\Search;

use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Override;

/**
 * Site search: a /search page, and <x-search /> for a site's own page or layout.
 * A site's own pages/search.php replaces the plugin's page.
 */
final class SearchPlugin implements Plugin
{
    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'search';
    }

    /** Its name in `./lapis plugins`. */
    #[Override]
    public function title(): string
    {
        return 'Search';
    }

    /** The /search page; <x-search /> is a component Tempest finds by itself. */
    #[Override]
    public function register(Extend $lapis): void
    {
        $lapis->pages(__DIR__ . '/../pages');
    }
}
