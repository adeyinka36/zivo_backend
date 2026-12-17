<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;

class CategoryCatalog
{
    public function sync(): void
    {
        $items = collect(config('business_categories.categories', []))
            ->filter(fn (mixed $item) => is_array($item) && isset($item['slug'], $item['name']))
            ->unique('slug')
            ->values();

        if ($items->isEmpty()) {
            return;
        }

        $slugs = [];

        foreach ($items as $item) {
            $slug = (string) $item['slug'];
            $slugs[] = $slug;

            Category::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => (string) $item['name'], 'active' => true]
            );
        }

        Category::query()->whereNotIn('slug', $slugs)->update(['active' => false]);
    }

    /**
     * @return Collection<int, Category>
     */
    public function active(): Collection
    {
        $this->sync();

        return Category::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }
}
