<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = $request->user()->categories()->latest()->get();

        return CategoryResource::collection($categories);
    }

    public function store(StoreCategoryRequest $request)
    {
        if (! $request->user()->tokenCan('categories:write')) {
            return response()->json(['message' => 'Este token no tiene permiso de escritura.'], 403);
        }

        $category = $request->user()->categories()->create($request->validated());

        return new CategoryResource($category);
    }

    public function show(Request $request, Category $category)
    {
        $this->authorize('view', $category);

        return new CategoryResource($category);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $this->authorize('update', $category);

        if (! $request->user()->tokenCan('categories:write')) {
            return response()->json(['message' => 'Este token no tiene permiso de escritura.'], 403);
        }

        $category->update($request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Request $request, Category $category)
    {
        $this->authorize('delete', $category);

        if (! $request->user()->tokenCan('categories:write')) {
            return response()->json(['message' => 'Este token no tiene permiso de escritura.'], 403);
        }

        $category->delete();

        return response()->json(null, 204);
    }
}