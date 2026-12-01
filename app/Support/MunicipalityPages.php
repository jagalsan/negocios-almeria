<?php

namespace App\Support;

use App\Models\Municipality;
use Illuminate\Support\Collection;

class MunicipalityPages
{
    /** @return Collection<int, Municipality> */
    public static function eligible(): Collection
    {
        return Municipality::withCount(['companies' => fn ($query) => $query->published()])
            ->whereNotIn('slug', config('directory.municipality_pages.exclude', []))
            ->get()
            ->where('companies_count', '>=', config('directory.municipality_pages.min_companies', 10))
            ->sortByDesc('companies_count')
            ->values();
    }

    public static function has(?string $slug): bool
    {
        return $slug !== null && self::eligible()->contains('slug', $slug);
    }
}
