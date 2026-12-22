<?php
/**
 * A search form and its results (the ?q= of the page it is on):
 *
 *   <x-search />
 *
 * See Lapis\Search\Search for what is searched.
 */

use function Lapis\cms;

$__q = cms()->query('q', '');
$__q = is_string($__q) ? trim($__q) : '';
$__locale = null;
foreach ($attributes ?? [] as $__key => $__value) {
    if ('locale' === (string) $__key && is_string($__value) && '' !== $__value) {
        $__locale = $__value;
    }
}
$__results = '' === $__q ? [] : \Tempest\Container\get(\Lapis\Search\Search::class)->search($__q, locale: $__locale);
?>
<form role="search" method="get" class="search">
    <input type="search" name="q" :value="$__q" :aria-label="\Tempest\Intl\translate('search.label')" :placeholder="\Tempest\Intl\translate('search.placeholder')">
    <button type="submit">{{ \Tempest\Intl\translate('search.button') }}</button>
</form>
<p :if="'' !== $__q && [] === $__results" class="search-empty">{{ \Tempest\Intl\translate('search.no_results', query: $__q) }}</p>
<ol :if="[] !== $__results" class="search-results">
    <li :foreach="$__results as $__result">
        <a :href="$__result['url']">{{ $__result['title'] }}</a>
        <p :if="'' !== $__result['snippet']">{!! $__result['snippet'] !!}</p>
    </li>
</ol>
