@php
$title = $ranking['seo']['title'];
$description = $ranking['seo']['description'];
$canonical = $ranking['seo']['canonical'];
$schema = [
    \App\Support\Seo::webPage('CollectionPage', $canonical, $title, $description, ['breadcrumb' => ['@id' => $canonical.'#breadcrumb'], 'mainEntity' => ['@id' => $canonical.'#list'], 'datePublished' => $ranking['publishedAt'], 'dateModified' => $ranking['reviewedAt'], 'publisher' => ['@id' => route('home').'#organization'], 'author' => $ranking['author']['schema'], 'about' => ['@type' => 'Thing', 'name' => $ranking['category']['namePlural'].' en Almería'], 'spatialCoverage' => ['@type' => 'AdministrativeArea', 'name' => $ranking['municipality'] ? $ranking['municipality'].' (Almería)' : 'Provincia de Almería'], 'abstract' => $ranking['summary']]),
    ['@type' => 'ItemList', '@id' => $canonical.'#list', 'name' => $ranking['h1'], 'numberOfItems' => count($ranking['entries']), 'itemListOrder' => 'https://schema.org/ItemListOrderAscending', 'itemListElement' => collect($ranking['entries'])->map(fn ($entry) => ['@type' => 'ListItem', 'position' => $entry['position'], 'name' => $entry['company']['name'], 'url' => $entry['company']['url'], 'description' => $entry['reason']])->values()->all()],
    $ranking['faq'] ? ['@type' => 'FAQPage', '@id' => $canonical.'#faq', 'mainEntity' => collect($ranking['faq'])->map(fn ($faq) => ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]])->values()->all()] : null,
    \App\Support\Seo::breadcrumbs($canonical, [['Rankings', route('rankings.index')], [$ranking['category']['namePlural'].($ranking['municipality'] ? ' en '.$ranking['municipality'] : ''), null]]),
];
@endphp
@extends('layouts.app')
@section('content')
<div class="container breadcrumbs"><ol><li><a href="{{ route('home') }}">Inicio</a></li><li><a href="{{ route('rankings.index') }}">Rankings</a></li><li>{{ $ranking['category']['namePlural'] }}@if($ranking['municipality']) en {{ $ranking['municipality'] }}@endif</li></ol></div>
<header class="page-heading"><div class="container heading-grid"><div><h1 class="h1 h1-ranking">{{ $ranking['h1'] }}</h1><div class="direct-answer">{{ $ranking['answer'] }}</div>@if($ranking['summary'])<p class="muted">{{ $ranking['summary'] }}</p>@endif</div><div class="heading-meta">Revisado el {{ \Carbon\Carbon::parse($ranking['reviewedAt'])->translatedFormat('j \d\e F \d\e Y') }}<br>Por @if($ranking['author']['url'])<a href="{{ $ranking['author']['url'] }}">{{ $ranking['author']['name'] }}</a>@else{{ $ranking['author']['name'] }}@endif<br>{{ count($ranking['entries']) }} empresas</div></div></header>
@if($ranking['editorLinked'])
<div class="container"><p class="alert">Transparencia: {{ implode(' y ', $ranking['editorLinked']) }} {{ count($ranking['editorLinked']) > 1 ? 'están vinculadas' : 'está vinculada' }} al editor de Negocios Almería. Consulta <a href="{{ route('pages.como-elaboramos-los-rankings') }}">cómo elaboramos los rankings</a> y <a href="{{ route('pages.sobre-negocios-almeria') }}">quién está detrás</a>.</p></div>
@endif
<div class="container">
@if(count($ranking['sponsored']))
<section class="sponsored">
    <span class="sponsored-label">Patrocinado</span>
    <p class="muted">Estas empresas pagan por aparecer aquí. No influye en el ranking.</p>
    @foreach($ranking['sponsored'] as $sponsor)
    <div class="sponsored-row">
        <span class="logo-box">{{ Str::upper(Str::substr($sponsor['company']['name'], 0, 2)) }}</span>
        <div><strong class="font-display">{{ $sponsor['company']['name'] }}</strong><div>{{ $sponsor['company']['shortDescription'] }}</div></div>
        <a class="button button-secondary button-small" href="{{ $sponsor['company']['website'] }}" rel="sponsored noopener">Web de {{ $sponsor['company']['name'] }}</a>
    </div>
    @endforeach
</section>
@endif
<section>
    <h2 class="section-title">Ranking {{ date('Y') }}</h2>
    <div class="ranking-list">
        @foreach($ranking['entries'] as $entry)
        <article class="ranking-row">
            <div class="ranking-position-block">
                <div class="ranking-position">{{ str_pad($entry['position'], 2, '0', STR_PAD_LEFT) }}</div>
                @if($entry['movement'] !== 0)<x-ranking-movement :movement="$entry['movement']" :label="$entry['movementLabel']" />@endif
            </div>
            <div class="logo-box">{{ Str::upper(Str::substr($entry['company']['name'], 0, 2)) }}</div>
            <div class="ranking-content">
                <h3><a href="{{ $entry['company']['url'] }}">{{ $entry['company']['name'] }}</a></h3>
                <p class="ranking-facts">
                    @if($entry['editorLinked'])<span class="badge">Vinculada al editor</span> @endif
                    {{ $entry['company']['municipality'] }}
                    @if($entry['company']['foundedYear'])
                        · Desde {{ $entry['company']['foundedYear'] }}
                    @endif
                    @if($entry['company']['googleRating'])
                        · {{ $entry['company']['googleRating'] }}/5 en Google
                    @endif
                </p>
                <p class="ranking-reason">{{ $entry['reason'] }}</p>
                <div class="row-actions">
                    <a class="button button-secondary button-small" href="{{ $entry['company']['url'] }}">Ficha de {{ $entry['company']['name'] }}</a>
                    @if($entry['company']['website'])
                    <a class="button button-link button-small" href="{{ $entry['company']['website'] }}" rel="noopener">Web de {{ $entry['company']['name'] }}</a>
                    @endif
                </div>
            </div>
        </article>
        @endforeach
    </div>
    <p style="margin-top:24px"><a class="button button-secondary" href="{{ $ranking['listingUrl'] }}">Directorio completo por municipio</a></p>
</section>
@php($cols = $ranking['columns'])
<section class="section"><h2 class="section-title">Comparativa</h2><div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Municipio</th>@if($cols['services'])<th>Servicios principales</th>@endif @if($cols['founded'])<th>Fundada</th>@endif @if($cols['rating'])<th>Valoración en Google</th>@endif</tr></thead><tbody>@foreach($ranking['entries'] as $entry)<tr><td><a href="{{ $entry['company']['url'] }}">{{ $entry['company']['name'] }}</a></td><td>{{ $entry['company']['municipality'] }}</td>@if($cols['services'])<td>{{ implode(', ', array_slice($entry['company']['services'], 0, 3)) }}</td>@endif @if($cols['founded'])<td>{{ $entry['company']['foundedYear'] }}</td>@endif @if($cols['rating'])<td>{{ $entry['company']['googleRating'] ? $entry['company']['googleRating'].'/5' : '' }}</td>@endif</tr>@endforeach</tbody></table></div></section>
<section class="section section-tint" style="margin-inline:calc(50% - 50vw);padding-inline:calc(50vw - 50%)"><div class="company-grid"><div><h2 class="section-title">Cómo hemos elegido</h2><ol>@foreach($ranking['criteria'] as $criterion)<li>{{ $criterion }}</li>@endforeach</ol><p><a href="{{ route('pages.como-elaboramos-los-rankings') }}">Lee la metodología completa</a></p></div><div class="heading-meta">El orden lo decide el equipo editorial. Revisamos el ranking al menos cada seis meses.</div></div></section>
<section class="section prose">{!! $ranking['introHtml'] !!}</section>
<section class="section reading"><h2 class="section-title">Preguntas frecuentes</h2><div class="faq">@foreach($ranking['faq'] as $faq)<details><summary>{{ $faq['q'] }}</summary><p>{{ $faq['a'] }}</p></details>@endforeach</div></section>
@if($ranking['related'])<section class="section reading"><h2 class="section-title">Otros rankings de empresas en Almería</h2><ul>@foreach($ranking['related'] as $related)<li><a href="{{ $related['url'] }}">{{ $related['name'] }}</a></li>@endforeach</ul></section>@endif
<section class="section section-tint" style="margin-inline:calc(50% - 50vw);padding-inline:calc(50vw - 50%)"><h2 class="section-title">¿Tu empresa debería estar aquí?</h2><p class="lead">{{ $ranking['closingText'] }}</p><div class="row-actions"><a class="button" href="{{ route('pages.anade-tu-empresa') }}">Añadir mi empresa</a><a class="button button-secondary" href="{{ route('pages.anade-tu-empresa') }}">Reclamar mi ficha</a></div></section>
</div>
@endsection
