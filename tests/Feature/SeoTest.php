<?php

use App\Models\Category;
use App\Models\Company;
use App\Models\Municipality;

function seoCompany(): Company
{
    $municipality = Municipality::create(['name' => 'Roquetas de Mar', 'slug' => 'roquetas-de-mar']);
    $category = Category::create(['name' => 'Agencia SEO', 'name_plural' => 'Agencias SEO', 'slug' => 'agencias-seo', 'is_published' => true]);
    $company = Company::create(['name' => 'Empresa Prueba', 'status' => 'published', 'origin' => 'admin', 'website_url' => 'https://empresa-prueba.es', 'short_description' => 'Agencias SEO en Roquetas.', 'description' => 'Texto de prueba.', 'services' => ['SEO local', 'Auditorías'], 'municipality_id' => $municipality->id]);
    $company->categories()->attach($category, ['is_primary' => true]);

    return $company;
}

function jsonLdGraph($response): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);
    expect($matches[1])->toHaveCount(1);

    return json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR)['@graph'];
}

it('genera title, description y schema de la ficha de empresa', function () {
    $company = seoCompany();

    $response = $this->get(route('companies.show', $company->slug))->assertOk()
        ->assertSee('<title>Empresa Prueba: agencia SEO en Roquetas de Mar</title>', false)
        ->assertSee('content="Empresa Prueba es una agencia SEO en Roquetas de Mar (Almería). Servicios: SEO local, Auditorías. Consulta su ficha, web y contacto."', false)
        ->assertSee('<link rel="canonical" href="'.route('companies.show', $company->slug).'">', false)
        ->assertSee('property="og:image"', false);

    expect(collect(jsonLdGraph($response))->pluck('@type')->all())
        ->toContain('Organization', 'WebSite', 'ProfilePage', 'ProfessionalService', 'BreadcrumbList');
});

it('desindexa los filtros de municipio y redirige los de especialidad', function () {
    seoCompany();
    $url = route('companies.index', ['municipio' => 'roquetas-de-mar']);

    $this->get($url)->assertOk()
        ->assertSee('Empresas digitales en Roquetas de Mar</h1>', false)
        ->assertDontSee('rel="canonical"', false)
        ->assertSee('content="noindex,follow"', false);
    $this->get(route('companies.index', ['categoria' => 'agencias-seo']))->assertRedirect(route('categories.show', 'agencias-seo'));
    $this->get(route('companies.index', ['categoria' => 'agencias-seo', 'municipio' => 'roquetas-de-mar']))->assertOk()->assertSee('content="noindex,follow"', false);
    $this->get(route('sitemap'))->assertOk()->assertDontSee('municipio=', false);
});

it('publica un único grafo JSON-LD válido en la portada', function () {
    $types = collect(jsonLdGraph($this->get(route('home'))->assertOk()))->pluck('@type')->all();

    expect($types)->toContain('Organization', 'WebSite', 'WebPage', 'ItemList');
});

it('redirige con 301 el ranking retirado de SEO en Roquetas al provincial', function () {
    $this->get('/mejores/agencias-seo-roquetas-de-mar')->assertStatus(301)->assertRedirect('/mejores/agencias-seo');
});

it('no pone canonical en páginas noindex ni enlaza el login con redirect desde las fichas', function () {
    $company = seoCompany();

    $this->get(route('login.spanish', ['redirect' => route('account.claims.create', $company->slug)]))->assertOk()
        ->assertSee('content="noindex', false)
        ->assertDontSee('rel="canonical"', false);
    $this->get(route('companies.show', $company->slug))->assertOk()
        ->assertSee('href="'.route('account.claims.create', $company->slug).'" rel="nofollow"', false)
        ->assertDontSee('acceder?redirect', false);
});

function municipalityFixture(int $companies, string $slug = 'el-ejido', string $name = 'El Ejido'): Municipality
{
    $municipality = Municipality::create(['name' => $name, 'slug' => $slug]);
    $category = Category::firstOrCreate(['slug' => 'agencias-seo'], ['name' => 'Agencia SEO', 'name_plural' => 'Agencias SEO', 'is_published' => true]);
    foreach (range(1, $companies) as $i) {
        $company = Company::create(['name' => "Empresa {$slug} {$i}", 'status' => 'published', 'origin' => 'admin', 'website_url' => "https://{$slug}{$i}.es", 'short_description' => 'Agencia de prueba.', 'description' => 'Texto.', 'municipality_id' => $municipality->id]);
        $company->categories()->attach($category, ['is_primary' => true]);
    }

    return $municipality;
}

it('publica páginas indexables solo para municipios con 10 empresas o más, salvo la capital', function () {
    municipalityFixture(10);
    municipalityFixture(12, 'almeria', 'Almería');
    $url = route('municipalities.show', 'el-ejido');

    $this->get($url)->assertOk()
        ->assertSee('Empresas digitales en El Ejido</h1>', false)
        ->assertSee('<link rel="canonical" href="'.$url.'">', false)
        ->assertSee('"numberOfItems":10', false)
        ->assertDontSee('noindex', false);
    $this->get(route('companies.index', ['municipio' => 'el-ejido']))->assertRedirect($url)->assertStatus(301);
    $this->get(route('companies.index', ['municipio' => 'almeria']))->assertOk()->assertSee('content="noindex,follow"', false);
    $this->get(route('municipalities.show', 'almeria'))->assertNotFound();
    $this->get(route('sitemap'))->assertSee($url, false)->assertDontSee('empresas-en/almeria', false);
    $this->get(route('home'))->assertSee('href="'.$url.'"', false);
});

it('redirige con 301 las fichas despublicadas al directorio de su categoría', function () {
    $company = seoCompany();
    Company::create(['name' => 'Otra', 'status' => 'published', 'origin' => 'admin', 'website_url' => 'https://otra.es', 'short_description' => 'Agencia.', 'description' => 'Texto.', 'municipality_id' => $company->municipality_id])
        ->categories()->attach($company->categories->first(), ['is_primary' => true]);
    $company->update(['status' => 'draft', 'published_at' => now()->subMonth()]);

    $this->get(route('companies.show', $company->slug))->assertStatus(301)->assertRedirect(route('categories.show', 'agencias-seo'));
    $this->get(route('companies.show', 'no-existe'))->assertNotFound();
});

it('marca en el ranking las empresas vinculadas al editor y firma con el fundador', function () {
    config(['legal.editor_companies' => ['agencia-1'], 'legal.founder_name' => 'Nombre Fundador']);
    [, $ranking] = listingFixture();

    $this->get(route('rankings.show', $ranking->slug))->assertOk()
        ->assertSee('Transparencia: Agencia 1 está vinculada al editor de Negocios Almería.', false)
        ->assertSee('Vinculada al editor')
        ->assertSee('>Nombre Fundador</a>', false)
        ->assertSee('"author":{"@id":"'.route('home').'#founder"}', false);
    $this->get(route('home'))->assertSee('rel="nofollow"', false);
});
