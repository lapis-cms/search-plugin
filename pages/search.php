<?php
/**
 * /search: the plugin's own page. A site with its own pages/search.php
 * (in its layout, with <x-search />) replaces it.
 */
?><!doctype html>
<html :lang="$cms->locale()">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ \Tempest\Intl\translate('search.title') }}</title>
<main>
<h1>{{ \Tempest\Intl\translate('search.title') }}</h1>
<x-search />
</main>
