<?php

declare(strict_types=1);

namespace Lapis\Search;

use function array_filter;
use function array_slice;
use function array_unique;
use function array_values;
use function mb_check_encoding;
use function mb_strlen;
use function mb_strtolower;
use function mb_substr;
use function preg_split;
use function trim;

/** The words of a search query. */
final class Words
{
    /** The longest query read, in characters. */
    private const int MAX_QUERY = 200;

    /** The most words of a query that count. */
    private const int MAX_WORDS = 8;

    /**
     * Lower case, at least 2 letters, at most 8; none for a query that is no UTF-8.
     *
     * @return list<string>
     */
    public static function of(string $query): array
    {
        if (! mb_check_encoding($query, encoding: 'UTF-8')) {
            return [];
        }

        $words = preg_split('/\s+/u', mb_strtolower(trim(mb_substr($query, start: 0, length: self::MAX_QUERY))));
        $long = array_filter(false === $words ? [] : $words, static fn (string $w): bool => mb_strlen($w) >= 2);

        return array_slice(array_values(array_unique($long)), offset: 0, length: self::MAX_WORDS);
    }
}
