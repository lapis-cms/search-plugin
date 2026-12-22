<?php

declare(strict_types=1);

namespace Lapis\Search;

use InvalidArgumentException;
use Lapis\Content\PageRepository;
use Lapis\Database\Db;
use Lapis\Seo\Sitemap;

use function array_column;
use function array_key_exists;
use function array_slice;
use function json_decode;
use function max;
use function substr;
use function trim;
use function usort;

/**
 * Searches the published pages a search engine may list (the sitemap's: no
 * drafts, noindex or pages behind sign-in): their title, description and
 * published blocks. Every word must match; the title counts most.
 *
 * shortcut: reads every published page and block per search, fine for a few hundred pages; build an index (FTS5) when a site has thousands.
 *
 * @phpstan-import-type Result from PageHit
 */
final readonly class Search
{
    /** The pages, which of them the sitemap lists, and the database the blocks are read from. */
    public function __construct(
        private PageRepository $pages,
        private Sitemap $sitemap,
        private Db $db,
    ) {}

    /**
     * The pages with every word of the query, the best first. Searches the active
     * language by default; pass a locale code or 'all' to override.
     *
     * @return list<Result> snippet is HTML: escaped, the matches in <mark>
     *
     * @throws InvalidArgumentException never: iterates configured locales
     */
    public function search(string $query, int $limit = 20, ?string $locale = null): array
    {
        $words = Words::of($query);

        if ([] === $words) {
            return [];
        }

        $public = array_column($this->sitemap->entries(), 'path', 'path');
        $texts = $this->blockTexts();
        /** @var list<array{score: int, result: Result}> $hits */
        $hits = [];

        foreach ($this->pages->query(limit: 50_000, locale: $locale) as $page) {
            $publicPath = trim($page->url(), characters: '/');

            if (null === $page->id || ! array_key_exists($publicPath, $public)) {
                continue;
            }

            $hit = PageHit::of($page, $texts[$page->id] ?? '', $words);

            if (null !== $hit) {
                $hits[] = $hit;
            }
        }

        usort(
            $hits,
            /**
             * @param array{score: int, result: Result} $a
             * @param array{score: int, result: Result} $b
             */
            static fn (array $a, array $b): int => $b['score'] <=> $a['score'],
        );

        return array_column(array_slice($hits, offset: 0, length: max(1, $limit)), 'result');
    }

    /**
     * The text of each page's published blocks.
     *
     * @return array<int, string> page id => the text
     */
    private function blockTexts(): array
    {
        /** @var list<array{scope: string, type: string, value: string}> $rows */
        $rows = $this->db->all("SELECT scope, type, value FROM blocks WHERE value IS NOT NULL AND {$this->db->like('scope')}", ['page:%']);
        $texts = [];

        foreach ($rows as $row) {
            if ('repeat' === $row['type'] || 'sections' === $row['type']) {
                continue; // the order of a repeat's or sections' items: ids/types, no text
            }

            $id = (int) substr($row['scope'], offset: 5);
            $texts[$id] = trim(($texts[$id] ?? '') . ' ' . Snippet::text(json_decode($row['value'], associative: true)));
        }

        return $texts;
    }
}
