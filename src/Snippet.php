<?php

declare(strict_types=1);

namespace Lapis\Search;

use function array_filter;
use function array_map;
use function html_entity_decode;
use function htmlspecialchars;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function max;
use function mb_stripos;
use function mb_strlen;
use function mb_substr;
use function preg_quote;
use function preg_replace;
use function preg_split;
use function str_replace;
use function strip_tags;
use function trim;

use const ENT_QUOTES;
use const PREG_SPLIT_DELIM_CAPTURE;

/** The text of a block, and the part of it a result shows. */
final class Snippet
{
    /** Parts of a block value that are no text (an image's file, a link's address). */
    private const array NOT_TEXT = ['src', 'href', 'newTab'];

    /** About how many characters a snippet has. */
    private const int LENGTH = 160;

    /** How many of them come before the first match. */
    private const int BEFORE = 60;

    /** The plain text of a block value: HTML without its tags, arrays (rows, fields) joined. */
    public static function text(mixed $value): string
    {
        if (is_string($value)) {
            // A space where a tag was, so "<p>a</p><p>b</p>" is two words.
            $plain = html_entity_decode(strip_tags(str_replace(search: '<', replace: ' <', subject: $value)), ENT_QUOTES, encoding: 'UTF-8');

            return trim((string) preg_replace('/\s+/u', replacement: ' ', subject: $plain));
        }

        if (! is_array($value)) {
            return '';
        }

        $parts = [];

        /** @var mixed $item */
        foreach ($value as $key => $item) {
            if (in_array($key, self::NOT_TEXT, strict: true)) {
                continue;
            }

            $parts[] = self::text($item);
        }

        return implode(' ', array_filter($parts, static fn (string $p): bool => '' !== $p));
    }

    /**
     * About 160 characters around the first match, escaped, the words in <mark>.
     *
     * @param non-empty-list<string> $words
     */
    public static function around(string $text, array $words): string
    {
        $total = mb_strlen($text);
        $at = mb_stripos($text, $words[0]);
        $start = false === $at ? 0 : max(0, $at - self::BEFORE);
        $part = mb_substr($text, $start, length: self::LENGTH);
        $part = $start > 0 ? (string) preg_replace('/^\S*\s+/u', replacement: '', subject: $part, limit: 1) : $part;
        $part = ($start + self::LENGTH) < $total ? (string) preg_replace('/\s+\S*$/u', replacement: '', subject: $part, limit: 1) : $part;
        $part = ($start > 0 ? '…' : '') . trim($part) . (($start + self::LENGTH) < $total ? '…' : '');

        $pattern = '/(' . implode('|', array_map(static fn (string $w): string => preg_quote($w, delimiter: '/'), $words)) . ')/iu';
        $pieces = preg_split($pattern, $part, limit: -1, flags: PREG_SPLIT_DELIM_CAPTURE);
        $html = '';

        // Odd pieces are the matches; everything is escaped before it is marked.
        foreach (false === $pieces ? [$part] : $pieces as $i => $piece) {
            $escaped = htmlspecialchars($piece, ENT_QUOTES, encoding: 'UTF-8');
            $html .= 1 === ($i % 2) ? "<mark>{$escaped}</mark>" : $escaped;
        }

        return $html;
    }
}
