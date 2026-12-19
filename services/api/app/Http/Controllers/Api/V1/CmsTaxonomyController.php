<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsTag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CmsTaxonomyController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'categories' => CmsCategory::query()->withCount('pages')->orderBy('name')->get(),
            'tags' => CmsTag::query()->withCount('pages')->orderBy('name')->get(),
        ]]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:cms_categories,slug'], 'description' => ['nullable', 'string', 'max:1000']]);

        return response()->json(['data' => CmsCategory::create($data)], 201);
    }

    public function storeTag(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:cms_tags,slug']]);

        return response()->json(['data' => CmsTag::create($data)], 201);
    }

    public function updateCategory(Request $request, CmsCategory $category): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('cms_categories', 'slug')->ignore($category)], 'description' => ['nullable', 'string', 'max:1000']]);
        $category->update($data);

        return response()->json(['data' => $category->fresh()]);
    }

    public function updateTag(Request $request, CmsTag $tag): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('cms_tags', 'slug')->ignore($tag)]]);
        $tag->update($data);

        return response()->json(['data' => $tag->fresh()]);
    }
}
