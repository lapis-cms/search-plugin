<?php

declare(strict_types=1);

namespace Lapis\Search;

use InvalidArgumentException;
use Lapis\Events\McpRegistering;
use Lapis\Mcp\McpException;
use Lapis\Mcp\McpTool;
use Tempest\EventBus\EventHandler;

use function array_key_exists;
use function count;
use function is_int;
use function is_numeric;
use function is_string;
use function max;
use function min;
use function trim;

/**
 * Exposes site search to Lapis's MCP server via a read-only `search_pages` tool.
 *
 * @phpstan-import-type Result from PageHit
 * @internal
 */
final readonly class AddSearchMcp
{
    /** Default number of results returned by `search_pages`. */
    private const int DEFAULT_LIMIT = 20;

    /** Maximum allowed `limit` argument. */
    private const int MAX_LIMIT = 50;

    /** The site search service. */
    public function __construct(
        private Search $search,
    ) {}

    /** Registers the `search_pages` MCP tool. */
    #[EventHandler]
    public function __invoke(McpRegistering $event): void
    {
        $event->tool(new McpTool(
            name: 'search_pages',
            description: 'Searches published, indexable pages across title, description, and published blocks. Every word in the query must match.',
            properties: [
                'query' => [
                    'type' => 'string',
                    'description' => 'Search query (non-empty string; every word must match).',
                ],
                'limit' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => self::MAX_LIMIT,
                    'description' => 'Maximum number of matching pages to return (1–50, default 20).',
                ],
                'locale' => [
                    'type' => 'string',
                    'description' => "Optional locale code (e.g. 'en', 'hu') or 'all' to search across all languages.",
                ],
            ],
            required: ['query'],
            handler: $this->searchPages(...),
            readOnly: true,
            destructive: false,
            idempotent: true,
        ));
    }

    /**
     * Executes the `search_pages` MCP tool.
     *
     * @param array<string, mixed> $args
     * @return array{query: string, count: int, results: list<Result>}
     * @throws McpException when arguments are invalid
     */
    private function searchPages(array $args): array
    {
        $query = $this->parseQuery($args);
        $limit = $this->parseLimit($args);
        $locale = $this->parseLocale($args);

        try {
            $results = $this->search->search($query, $limit, $locale);
        } catch (InvalidArgumentException $e) {
            throw McpException::tool($e->getMessage());
        }

        return [
            'query' => $query,
            'count' => count($results),
            'results' => $results,
        ];
    }

    /**
     * Parses and validates the required non-empty `query` argument.
     *
     * @param array<string, mixed> $args
     * @throws McpException when query is missing, not a string, or blank
     */
    private function parseQuery(array $args): string
    {
        if (! array_key_exists('query', $args) || ! is_string($args['query'])) {
            throw McpException::tool("Missing required string argument 'query'.");
        }

        $query = trim($args['query']);

        if ('' === $query) {
            throw McpException::tool("Argument 'query' must be a non-empty string.");
        }

        return $query;
    }

    /**
     * Parses the optional `limit` argument, clamped to 1..50.
     *
     * @param array<string, mixed> $args
     * @throws McpException when limit is not an integer
     */
    private function parseLimit(array $args): int
    {
        if (! array_key_exists('limit', $args) || null === $args['limit']) {
            return self::DEFAULT_LIMIT;
        }

        if (! is_int($args['limit']) && ! is_numeric($args['limit'])) {
            throw McpException::tool("Argument 'limit' must be an integer.");
        }

        return max(1, min(self::MAX_LIMIT, (int) $args['limit']));
    }

    /**
     * Parses the optional `locale` argument.
     *
     * @param array<string, mixed> $args
     * @throws McpException when locale is not a string
     */
    private function parseLocale(array $args): ?string
    {
        if (! array_key_exists('locale', $args) || null === $args['locale']) {
            return null;
        }

        if (! is_string($args['locale'])) {
            throw McpException::tool("Argument 'locale' must be a string.");
        }

        $locale = trim($args['locale']);

        return '' === $locale ? null : $locale;
    }
}
