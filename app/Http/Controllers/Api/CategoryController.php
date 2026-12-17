<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\SuccessResponse;
use App\Services\CategoryCatalog;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(CategoryCatalog $catalog): JsonResponse
    {
        $categories = $catalog->active()->map(fn ($category) => [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
        ])->values();

        return SuccessResponse::make('Categories', [
            'min_selection' => (int) config('business_categories.min_selection', 1),
            'max_selection' => (int) config('business_categories.max_selection', 5),
            'categories' => $categories,
        ]);
    }
}
