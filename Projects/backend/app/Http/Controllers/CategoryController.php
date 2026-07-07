<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Full category tree (top-level parents with one level of children),
     * server-ordered by position then name. Bounded set — not paginated.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * A single category by slug, with its parent and children.
     * (Paginated articles are added in the Articles sprint.)
     */
    public function show(Category $category): CategoryResource
    {
        $category->load(['parent', 'children']);

        return new CategoryResource($category);
    }
}
