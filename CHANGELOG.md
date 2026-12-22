# Changelog

## 1.2.0 – 2026-12-22

- Added MCP support for Lapis 1.3+: read-only `search_pages` tool (`query`, optional `limit` 1–50, optional `locale`).

## 1.1.0 – 2026-12-22

- Multilingual support for Lapis 1.2: `Search::search()` and `<x-search />` filter results to the active language by default (`locale` parameter or `<x-search locale="all" />` to search across languages) and match localized sitemap URLs (such as `/en/about`).
- Skips `sections` layout order blocks (just like `repeat` blocks) so section IDs and type slugs never appear in search snippets while all section content blocks remain searchable.

## 1.0.0 – 2026-12-01

The first release, for Lapis 1.0: a `/search` page and an `<x-search />` component over the published pages (title, description, published blocks), the pages a search engine may list only. English and Hungarian texts.
