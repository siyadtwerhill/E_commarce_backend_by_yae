<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * GET /categories — List all categories (public)
     */
    public function index()
    {
        $categories = Category::with('children')
            ->whereNull('parent_id') // top-level only, children nested
            ->latest()
            ->get();

        return response()->json([
            'message'    => 'Categories fetched successfully',
            'categories' => $categories,
        ]);
    }

    /**
     * POST /categories — Create category (Admin)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:categories,name',
            'slug'        => 'nullable|string|unique:categories,slug',
            'description' => 'nullable|string',
            'image'       => 'nullable|url',
            'parent_id'   => 'nullable|exists:categories,id',
            'is_active'   => 'boolean',
        ]);

        $category = Category::create($validated);

        return response()->json([
            'message'  => 'Category created successfully',
            'category' => $category,
        ], 201);
    }

    /**
     * PUT /categories/{id} — Update category (Admin)
     */
    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255|unique:categories,name,' . $id,
            'slug'        => 'nullable|string|unique:categories,slug,' . $id,
            'description' => 'nullable|string',
            'image'       => 'nullable|url',
            'parent_id'   => 'nullable|exists:categories,id',
            'is_active'   => 'boolean',
        ]);

        $category->update($validated);

        return response()->json([
            'message'  => 'Category updated successfully',
            'category' => $category->fresh()->load('children'),
        ]);
    }

    /**
     * DELETE /categories/{id} — Delete category (Admin)
     * Products using this category will have category_id set to NULL (nullOnDelete)
     */
    public function destroy(string $id)
    {
        $category = Category::findOrFail($id);
        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}