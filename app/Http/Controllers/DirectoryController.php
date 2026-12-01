<?php

namespace App\Http\Controllers;

use App\Actions\BuildLlmsTxt;
use App\Data\CompanyPresenter;
use App\Data\RankingPresenter;
use App\Enums\CompanyStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\Municipality;
use App\Models\Page;
use App\Models\Ranking;
use App\Support\MunicipalityPages;
use App\Support\RankingPositions;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    public function home()
    {
        return view('pages.home', [
            'rankings' => Ranking::published()->with(['category', 'entries' => fn ($query) => $query->whereHas('company', fn ($query) => $query->published()), 'entries.company'])->latest('reviewed_at')->get(),
            'stats' => [
                'companies' => Company::published()->count(),
                'rankings' => Ranking::published()->count(),
                'municipalities' => Municipality::whereHas('companies', fn ($query) => $query->published())->count(),
            ],
            'municipalities' => Municipality::withCount(['companies' => fn ($query) => $query->published()])->orderByDesc('companies_count')->take(7)->get(),
            'municipalityPages' => MunicipalityPages::eligible()->pluck('slug'),
        ]);
    }

    public function rankings()
    {
        return view('pages.rankings', ['rankings' => Ranking::published()->with(['category', 'entries' => fn ($query) => $query->whereHas('company', fn ($query) => $query->published()), 'entries.company'])->orderBy('title')->get()]);
    }

    public function ranking(string $slug)
    {
        $ranking = Ranking::published()->where('slug', $slug)->firstOrFail();

        return view('pages.ranking', ['ranking' => RankingPresenter::make($ranking)]);
    }

    public function companies(Request $request)
    {
        if ($request->filled('categoria') && ! $request->filled('municipio') && Category::where('is_published', true)->where('slug', $request->string('categoria')->toString())->exists()) {
            return redirect()->route('categories.show', $request->string('categoria')->toString(), 301);
        }

        if ($request->filled('municipio') && ! $request->filled('categoria') && MunicipalityPages::has($request->string('municipio')->toString())) {
            return redirect()->route('municipalities.show', $request->string('municipio')->toString(), 301);
        }

        $query = Company::published()->with(['municipality', 'categories'])->orderBy('name');
        $query->when($request->string('categoria')->toString(), fn ($query, $slug) => $query->whereHas('categories', fn ($query) => $query->where('slug', $slug)));
        $query->when($request->string('municipio')->toString(), fn ($query, $slug) => $query->whereHas('municipality', fn ($query) => $query->where('slug', $slug)));

        $municipalities = Municipality::orderBy('name')->get();
        $municipality = $municipalities->firstWhere('slug', $request->string('municipio')->toString());
        $companies = $query->paginate(24)->withQueryString();
        $indexable = ! $request->filled('categoria') && ! $request->filled('municipio') && $companies->isNotEmpty();
        $canonicalQuery = array_filter(['municipio' => $municipality?->slug, 'page' => $companies->currentPage() > 1 ? $companies->currentPage() : null]);

        return view('pages.companies', [
            'companies' => $companies,
            'categories' => Category::where('is_published', true)->withCount(['companies' => fn ($query) => $query->published()])->orderBy('sort_order')->get(),
            'municipalities' => $municipalities,
            'municipality' => $municipality,
            'localRankings' => Ranking::published()->whereNotNull('municipality_id')->with(['category', 'municipality'])->get(),
            'robots' => $indexable ? null : 'noindex,follow',
            'canonical' => route('companies.index', $canonicalQuery),
        ]);
    }

    public function category(string $slug)
    {
        $category = Category::where('is_published', true)->where('slug', $slug)->firstOrFail();
        $ranking = Ranking::published()->where('category_id', $category->id)->whereNull('municipality_id')->first();
        $positions = $ranking ? RankingPositions::visibleEntries($ranking)->values()->mapWithKeys(fn ($entry, $index) => [$entry->company_id => $index + 1]) : collect();
        $companies = $category->companies()->published()->with('municipality')->get()
            ->sortBy([fn ($a, $b) => $positions->get($a->id, PHP_INT_MAX) <=> $positions->get($b->id, PHP_INT_MAX), fn ($a, $b) => strcoll($a->name, $b->name)])
            ->values();
        abort_if($companies->isEmpty(), 404);

        return view('pages.category', [
            'category' => $category,
            'ranking' => $ranking,
            'positions' => $positions,
            'companies' => $companies,
            'municipalRankings' => Ranking::published()->where('category_id', $category->id)->whereNotNull('municipality_id')->with('municipality')->get(),
            'others' => Category::where('is_published', true)->whereKeyNot($category->id)->whereHas('companies', fn ($query) => $query->published())->orderBy('sort_order')->get(),
        ]);
    }

    public function municipality(string $slug)
    {
        $municipality = MunicipalityPages::eligible()->firstWhere('slug', $slug);
        abort_unless($municipality, 404);
        $companies = Company::published()->where('municipality_id', $municipality->id)->with(['categories' => fn ($query) => $query->where('is_published', true)])->orderBy('name')->get();
        $groups = $companies->groupBy(fn ($company) => ($company->categories->first(fn ($category) => $category->pivot->is_primary) ?? $company->categories->first())?->id ?? 0)
            ->sortByDesc(fn ($group) => $group->count());

        return view('pages.municipality', [
            'municipality' => $municipality,
            'companies' => $companies,
            'groups' => $groups,
            'categories' => Category::whereIn('id', $groups->keys())->get()->keyBy('id'),
            'localRankings' => Ranking::published()->where('municipality_id', $municipality->id)->with('category')->get()->keyBy('category_id'),
            'others' => MunicipalityPages::eligible()->where('id', '!=', $municipality->id)->values(),
        ]);
    }

    public function company(string $slug)
    {
        $company = Company::published()->where('slug', $slug)->first();

        if (! $company) {
            $retired = Company::where('slug', $slug)->whereNotNull('published_at')
                ->whereIn('status', [CompanyStatus::Draft->value, CompanyStatus::Archived->value, CompanyStatus::Rejected->value])
                ->with('categories')->firstOrFail();
            $category = $retired->categories->sortByDesc(fn ($category) => (int) $category->pivot->is_primary)
                ->first(fn ($category) => $category->is_published && $category->companies()->published()->exists());

            return redirect($category ? route('categories.show', $category->slug) : route('companies.index'), 301);
        }

        return view('pages.company', ['company' => CompanyPresenter::make($company)]);
    }

    public function search(Request $request)
    {
        $term = trim($request->string('q')->toString());
        $companies = strlen($term) >= 2 ? Company::published()->where(fn ($query) => $query->where('name', 'like', "%{$term}%")->orWhere('short_description', 'like', "%{$term}%"))->take(12)->get() : collect();
        $rankings = strlen($term) >= 2 ? Ranking::published()->where(fn ($query) => $query->where('title', 'like', "%{$term}%")->orWhere('answer', 'like', "%{$term}%"))->take(6)->get() : collect();

        return view('pages.search', compact('term', 'companies', 'rankings'));
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('status', 'published')->firstOrFail();
        $view = in_array($slug, ['aviso-legal', 'privacidad', 'cookies', 'condiciones'], true) ? 'pages.legal' : 'pages.static';

        return view($view, compact('page'));
    }

    public function sitemap()
    {
        return response()->view('pages.sitemap', [
            'rankings' => Ranking::published()->get(['slug', 'updated_at']),
            'companies' => Company::published()->where('seo_noindex', false)->get(['slug', 'updated_at']),
            'categories' => Category::where('is_published', true)->whereHas('companies', fn ($query) => $query->published())->withMax(['companies as last_update' => fn ($query) => $query->published()], 'companies.updated_at')->orderBy('sort_order')->get(),
            'lastModified' => Company::published()->max('updated_at'),
            'rankingsModified' => Ranking::published()->max('updated_at'),
            'pages' => Page::where('status', 'published')->get(['slug', 'updated_at']),
            'municipalities' => MunicipalityPages::eligible()->each(fn ($municipality) => $municipality->last_update = Company::published()->where('municipality_id', $municipality->id)->max('updated_at')),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function llms()
    {
        return response(app(BuildLlmsTxt::class)->handle())->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
