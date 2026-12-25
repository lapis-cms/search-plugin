# Lapis search

Add search to [Lapis CMS](https://lapis-cms.dev). Use the built-in `/search` page or place `<x-search />` in your own template.

```bash
composer require lapis/search
```

`/search` works at once. To show it in the site's layout, make your own `pages/search.php`, which replaces the plugin's:

```html
<x-layout title="Search">
    <h1>Search</h1>
    <x-search />
</x-layout>
```

The component displays a search form and its results on the same page. You can include it in the layout header. The query goes in `?q=`.

By default, the search uses the current language. Use `<x-search locale="all" />` for all languages or supply a specific language code.

## What is searched

The plugin searches published pages that appear in the sitemap. It excludes drafts, `noindex` pages and pages that require sign-in.

Every search term must match. Matches in the title rank highest, followed by the description. The search also checks published block content, including text, rich text without HTML tags, link labels, image descriptions and text in plugin blocks.

Not searched: global blocks (they are on every page), drafts, data tables, and file pages nobody edited (they have no record).

Each result is `['url' => …, 'title' => …, 'snippet' => …]`, where the snippet is escaped HTML with the matches in `<mark>`. From PHP: `\Tempest\Container\get(\Lapis\Search\Search::class)->search('bread', limit: 10)`.

Accents count: `kave` does not find `kávé`. The plugin includes English and Hungarian translations. To change the wording, override `search.*` in `app/localization.<locale>.yml`.

The search reads the pages on every query, which is fast for a few hundred pages. A site with thousands needs an index, which this version does not build.

## MCP

With Lapis 1.3+, the plugin registers a read-only MCP tool automatically over both stdio (`./lapis mcp`) and remote HTTP (`/_lapis/mcp`):

- **Tool `search_pages`:** searches published, indexable pages. Requires `query` (non-empty string), with optional `limit` (`1`–`50`, default `20`) and `locale` (locale code or `'all'`). Returns `query`, `count`, and matching `results`.
