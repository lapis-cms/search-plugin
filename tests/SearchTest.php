<?php

declare(strict_types=1);

use Lapis\Content\BlockRepository;
use Lapis\Content\PageRepository;
use Lapis\LapisConfig;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('search');
});

it('finds published pages by title, description and blocks, the title first', function () {
    $this->page('bread', 'Bread')->withBlocks(['lead' => 'Sourdough every morning.']);
    $this->page('cakes', 'Cakes')->withBlocks(['body' => ['type' => 'richtext', 'value' => '<p>Cakes</p><p>with <b>bread</b> crumbs &amp; cream</p>']]);
    $this->page('about', 'About us')->with(['description' => 'A small bakery.']);

    expect(array_column($this->search('bread'), 'url'))
        ->toBe(['/bread', '/cakes'])
        ->and($this->search('BAKERY')[0]['url'])
        ->toBe('/about')
        ->and($this->search('crumbs cream')[0]['snippet'])
        ->toBe('Cakes with bread <mark>crumbs</mark> &amp; <mark>cream</mark>');
});

it('needs every word to match', function () {
    $this->page('bread', 'Bread')->withBlocks(['lead' => 'Sourdough every morning.']);

    expect($this->search('sourdough morning'))
        ->toHaveCount(1)
        ->and($this->search('sourdough evening'))
        ->toBeEmpty()
        ->and($this->search(' a '))
        ->toBeEmpty();
});

it('leaves out drafts, unpublished blocks and noindex pages', function () {
    $this->page('draft', 'Secret bread', status: 'draft');
    $this->page('later', 'Later')->withDrafts(['lead' => 'Secret bread']);
    $this->page('hidden', 'Hidden bread')->with(['meta' => ['noindex' => true]]);

    expect($this->search('bread'))->toBeEmpty();
});

it('escapes the snippet', function () {
    $this->page('x', 'X')->withBlocks(['lead' => '<script>alert(1)</script> 5 > 3 & "bread"']);

    expect($this->search('bread')[0]['snippet'])->toBe('alert(1) 5 &gt; 3 &amp; &quot;<mark>bread</mark>&quot;');
});

it('shows the results on /search', function () {
    $this->page('bread', 'Bread')->withBlocks(['lead' => 'Sourdough every morning.']);

    $response = $this->visit('/search', ['q' => 'sourdough'])->assertOk();
    $this->assertSeeText($response, 'Bread');
    expect($response->body)->toContain('<mark>Sourdough</mark>')->toContain('href="/bread"');

    $this->assertSeeText($this->visit('/search', ['q' => 'nothing-like-it'])->assertOk(), 'Nothing found for “nothing-like-it”.');
    $this->visit('/search', ['q' => ['not', 'a', 'string']])->assertOk();
});

it('filters search results by the active locale on multilingual sites', function () {
    $config = $this->container->get(LapisConfig::class);
    $config->locale = 'hu';
    $config->locales = ['hu' => 'Magyar', 'en' => 'English'];

    $pages = $this->container->get(PageRepository::class);
    $hu = $pages->create('kenyer', 'Kovászos kenyér', status: 'published', locale: 'hu');
    $en = $pages->create('bread', 'Sourdough bread', status: 'published', locale: 'en');
    $blocks = $this->container->get(BlockRepository::class);
    $blocks->saveDraft($hu->scope(), 'lead', 'text', 'Friss kézműves pékáru minden reggel.');
    $blocks->saveDraft($en->scope(), 'lead', 'text', 'Fresh artisan bakery every morning.');
    $blocks->publish();

    // Default locale (/search) finds only Hungarian pages.
    $huResponse = $this->visit('/search', ['q' => 'kenyér'])->assertOk();
    expect($huResponse->body)
        ->toContain('href="/kenyer"')
        ->not->toContain('href="/en/bread"');

    // English locale (/en/search) finds only English pages with /en/ URLs.
    $enResponse = $this->visit('/en/search', ['q' => 'bread'])->assertOk();
    expect($enResponse->body)
        ->toContain('href="/en/bread"')
        ->not->toContain('href="/kenyer"');

    // Searching across all locales finds both.
    $huPages = $this->search('kenyér', locale: 'hu');
    $enPages = $this->search('bread', locale: 'en');
    expect(array_column($huPages, 'url'))
        ->toBe(['/kenyer'])
        ->and(array_column($enPages, 'url'))
        ->toBe(['/en/bread'])
        ->and($this->search('bread', locale: 'hu'))
        ->toBeEmpty()
        ->and(array_column($this->search('bread', locale: 'all'), 'url'))
        ->toBe(['/en/bread']);
});

it('ignores sections layout order blocks while indexing their child blocks', function () {
    $this->page('workshop', 'Workshop')->withBlocks([
        'body' => ['type' => 'sections', 'value' => [['id' => 'sec_xyz987', 'type' => 'hero']]],
        'body.sec_xyz987.heading' => 'Weekend sourdough class',
    ]);

    expect($this->search('sec_xyz987'))
        ->toBeEmpty()
        ->and(array_column($this->search('sourdough'), 'url'))
        ->toBe(['/workshop']);
});
