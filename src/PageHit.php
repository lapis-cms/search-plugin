<?php

declare(strict_types=1);

namespace Lapis\Search;

use Lapis\Content\Page;

use function mb_strtolower;
use function str_contains;
use function substr_count;

/**
 * How well a page matches a query.
 *
 * @phpstan-type Result array{url: string, title: string, snippet: string}
 */
final class PageHit
{
    /**
     * A page's score and result, or null when a word is missing from it. A
     * match in the title counts five times, in the description twice.
     *
     * @param non-empty-list<string> $words
     *
     * @return ?array{score: int, result: Result}
     */
    public static function of(Page $page, string $body, array $words): ?array
    {
        $title = mb_strtolower($page->title);
        $description = mb_strtolower($page->description);
        $lowerBody = mb_strtolower($body);
        $score = 0;

        foreach ($words as $word) {
            $count = (5 * substr_count($title, $word)) + (2 * substr_count($description, $word)) + substr_count($lowerBody, $word);

            if (0 === $count) {
                return null;
            }

            $score += $count;
        }

        // The snippet comes from the blocks when the first word is there, else from the description.
        $fromBody = '' === $page->description || '' !== $body && str_contains($lowerBody, $words[0]);
        $snippet = Snippet::around($fromBody ? $body : $page->description, $words);

        return ['score' => $score, 'result' => ['url' => $page->url(), 'title' => $page->title, 'snippet' => $snippet]];
    }
}
