<?php

declare(strict_types=1);

use Lapis\Content\BlockRepository;
use Lapis\Content\PageRepository;
use Lapis\LapisConfig;
use Lapis\Mcp\McpContext;
use Lapis\Mcp\McpServer;

it('registers the search_pages tool in MCP tools/list including read-only mode', function () {
    $server = $this->container->get(McpServer::class);
    $roCtx = new McpContext(transport: 'stdio', readOnly: true);

    $response = json_decode(
        (string) $server->handleMessage((string) json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']), $roCtx),
        associative: true,
    );

    $tools = array_column($response['result']['tools'], null, 'name');

    expect($tools)
        ->toHaveKey('search_pages')
        ->and($tools['search_pages']['annotations'])
        ->toMatchArray([
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
        ])
        ->and($tools['search_pages']['inputSchema']['required'])
        ->toBe(['query']);
});

it('searches published pages via the search_pages MCP tool including read-only mode and limit', function () {
    $this->page('bread', 'Bread')->withBlocks(['lead' => 'Sourdough every morning.']);
    $this->page('cakes', 'Cakes')->withBlocks(['body' => 'Cakes with bread crumbs.']);
    $this->page('draft', 'Draft bread', status: 'draft');

    $server = $this->container->get(McpServer::class);
    $call = static fn (array $args, ?McpContext $ctx = null): array => json_decode(
        (string) $server->handleMessage(
            (string) json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/call',
                'params' => ['name' => 'search_pages', 'arguments' => $args],
            ]),
            $ctx,
        ),
        associative: true,
    )['result'];

    $result = $call(['query' => 'bread'], new McpContext(transport: 'stdio', readOnly: true));

    expect($result['isError'])
        ->toBeFalse()
        ->and($result['structuredContent']['query'])
        ->toBe('bread')
        ->and($result['structuredContent']['count'])
        ->toBe(2)
        ->and(array_column($result['structuredContent']['results'], 'url'))
        ->toBe(['/bread', '/cakes']);

    $limited = $call(['query' => 'bread', 'limit' => 1]);
    expect($limited['isError'])
        ->toBeFalse()
        ->and($limited['structuredContent']['count'])
        ->toBe(1)
        ->and(array_column($limited['structuredContent']['results'], 'url'))
        ->toBe(['/bread']);
});

it('filters search_pages MCP results by locale on multilingual sites', function () {
    $config = $this->container->get(LapisConfig::class);
    $config->locale = 'hu';
    $config->locales = ['hu' => 'Magyar', 'en' => 'English'];

    $pages = $this->container->get(PageRepository::class);
    $hu = $pages->create('kenyer', 'Kovászos kenyér', status: 'published', locale: 'hu');
    $en = $pages->create('bread', 'Sourdough bread', status: 'published', locale: 'en');
    $blocks = $this->container->get(BlockRepository::class);
    $blocks->saveDraft($hu->scope(), 'lead', 'text', 'Friss kézműves pékáru.');
    $blocks->saveDraft($en->scope(), 'lead', 'text', 'Fresh artisan bakery.');
    $blocks->publish();

    $server = $this->container->get(McpServer::class);
    $call = static fn (array $args): array => json_decode(
        (string) $server->handleMessage((string) json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'search_pages', 'arguments' => $args],
        ])),
        associative: true,
    )['result'];

    $enOnly = $call(['query' => 'bread', 'locale' => 'en']);
    expect($enOnly['isError'])
        ->toBeFalse()
        ->and($enOnly['structuredContent']['count'])
        ->toBe(1)
        ->and(array_column($enOnly['structuredContent']['results'], 'url'))
        ->toBe(['/en/bread']);

    $huOnly = $call(['query' => 'bread', 'locale' => 'hu']);
    expect($huOnly['isError'])
        ->toBeFalse()
        ->and($huOnly['structuredContent']['count'])
        ->toBe(0);

    $allLocales = $call(['query' => 'bread', 'locale' => 'all']);
    expect($allLocales['isError'])
        ->toBeFalse()
        ->and(array_column($allLocales['structuredContent']['results'], 'url'))
        ->toBe(['/en/bread']);
});

it('rejects missing or blank query and invalid arguments in search_pages', function () {
    $server = $this->container->get(McpServer::class);
    $call = static fn (array $args): array => json_decode(
        (string) $server->handleMessage((string) json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'search_pages', 'arguments' => $args],
        ])),
        associative: true,
    )['result'];

    expect($call([])['isError'])->toBeTrue();
    expect($call(['query' => '   '])['isError'])->toBeTrue();
    expect($call(['query' => 'bread', 'limit' => 'many'])['isError'])->toBeTrue();
});
