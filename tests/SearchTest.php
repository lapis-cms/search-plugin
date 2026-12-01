<?php

declare(strict_types=1);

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
