@php
$place = $municipality->name;
$canonical = route('municipalities.show', $municipality->slug);
$count = $companies->count();
$groupName = fn ($id) => isset($categories[$id]) ? \App\Support\Seo::lowerFirst($categories[$id]->name_plural) : 'otras empresas digitales';
$names = $groups->map(fn ($group, $id) => $group->count().' '.$groupName($id))->values();
$namesText = $names->count() > 1 ? $names->slice(0, -1)->join(', ').' y '.$names->last() : $names->first();
$title = \App\Support\Seo::title("Empresas digitales en {$place} (Almería) · Negocios Almería", "Empresas digitales en {$place} (Almería)", "Empresas digitales en {$place}");
$description = \App\Support\Seo::description("{$count} empresas digitales con sede en {$place} (Almería): ".$groups->keys()->take(3)->map($groupName)->join(', ').'. Servicios, contacto y rankings locales.');
$schema = [
    \App\Support\Seo::webPage('CollectionPage', $canonical, $title, $description, ['breadcrumb' => ['@id' => $canonical.'#breadcrumb'], 'mainEntity' => ['@id' => $canonical.'#list'], 'spatialCoverage' => ['@type' => 'AdministrativeArea', 'name' => $place.' (Almería)']]),
    ['@type' => 'ItemList', '@id' => $canonical.'#list', 'name' => "Empresas digitales en {$place}", 'numberOfItems' => $count, 'itemListElement' => $groups->flatten(1)->values()->map(fn ($company, $index) => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $company->name, 'url' => route('companies.show', $company->slug)])->all()],
    \App\Support\Seo::breadcrumbs($canonical, [['Empresas', route('companies.index')], [$place, null]]),
];
@endphp
@extends('layouts.app')
@section('content')
<div class="container breadcrumbs"><ol><li><a href="{{ route('home') }}">Inicio</a></li><li><a href="{{ route('companies.index') }}">Empresas</a></li><li>{{ $place }}</li></ol></div>
<header class="page-heading"><div class="container">
    <h1 class="h1 h1-ranking">Empresas digitales en {{ $place }}</h1>
    <p class="lead">Este directorio reúne las {{ $count }} empresas digitales con web propia y sede en {{ $place }} (Almería), agrupadas por su especialidad principal: {{ $namesText }}. Cada ficha recoge servicios y contacto.@if($localRankings->isNotEmpty()) Si buscas las mejores de una especialidad, consulta los rankings de {{ $place }}.@endif</p>
</div></header>
<div class="container">
@if($localRankings->isNotEmpty())
<section class="section">
    <h2 class="section-title">Rankings de {{ $place }}</h2>
    <nav class="category-index" aria-label="Rankings de {{ $place }}">@foreach($localRankings as $local)<a class="badge" href="{{ route('rankings.show', $local->slug) }}">{{ $local->category->name_plural }} en {{ $place }}</a>@endforeach</nav>
</section>
@endif
<section class="section">
    @foreach($groups as $id => $group)
    <h2 class="section-title">{{ ucfirst($groupName($id)) }} en {{ $place }}</h2>
    @if($localRankings->has($id))<p><a href="{{ route('rankings.show', $localRankings[$id]->slug) }}">Ranking de {{ $groupName($id) }} en {{ $place }}</a></p>@endif
    <div class="company-list">
        @foreach($group as $company)
        <a class="company-list-row" href="{{ route('companies.show', $company->slug) }}">
            <span class="logo-box">{{ Str::upper(Str::substr($company->name, 0, 2)) }}</span>
            <span><h3>{{ $company->name }}</h3><span class="muted">{{ $company->short_description }}</span></span>
            <span class="muted font-display">{{ $company->categories->pluck('name')->take(2)->join(' · ') }}</span>
        </a>
        @endforeach
    </div>
    @endforeach
</section>
<section class="section reading">
    <h2 class="section-title">Otros municipios</h2>
    <nav class="category-index" aria-label="Otros municipios">@foreach($others as $other)<a class="badge" href="{{ route('municipalities.show', $other->slug) }}">{{ $other->name }} ({{ $other->companies_count }})</a>@endforeach<a class="badge" href="{{ route('companies.index') }}">Toda la provincia</a></nav>
</section>
</div>
@endsection
