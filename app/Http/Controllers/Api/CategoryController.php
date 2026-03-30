<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    // ── Public: List all categories ───────────────────────────
    public function index()
    {
        $categories = Category::with('children')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->get()
            ->map(fn($cat) => $this->formatCategory($cat));

        return response()->json([
            'result'     => true,
            'categories' => $categories,
        ]);
    }

    // ── Public: Show single category with products ────────────
    public function show(Category $category)
    {
        $category->load(['children', 'products' => function($q) {
            $q->where('is_active', true)->take(20);
        }]);

        return response()->json([
            'result'   => true,
            'category' => $this->formatCategory($category, true),
        ]);
    }

    // ── Admin: Create category ────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'parent_id'   => 'nullable|exists:categories,id',
            'image'       => 'nullable|image|max:2048',
            'is_active'   => 'boolean',
        ]);

        $data = $request->only(['name', 'description', 'parent_id', 'is_active']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category = Category::create($data);

        return response()->json([
            'result'   => true,
            'message'  => 'Category created successfully',
            'category' => $this->formatCategory($category),
        ], 201);
    }

    // ── Admin: Update category ────────────────────────────────
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'parent_id'   => 'nullable|exists:categories,id',
            'image'       => 'nullable|image|max:2048',
            'is_active'   => 'boolean',
        ]);

        $data = $request->only(['name', 'description', 'parent_id', 'is_active']);

        if ($request->hasFile('image')) {
            // Delete old image
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category->update($data);

        return response()->json([
            'result'   => true,
            'message'  => 'Category updated successfully',
            'category' => $this->formatCategory($category),
        ]);
    }

    // ── Admin: Delete category ────────────────────────────────
    public function destroy(Category $category)
    {
        if ($category->products()->count() > 0) {
            return response()->json([
                'result'  => false,
                'message' => 'Cannot delete category with products',
            ], 422);
        }

        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return response()->json([
            'result'  => true,
            'message' => 'Category deleted successfully',
        ]);
    }

    // ── Format category ───────────────────────────────────────
    private function formatCategory($category, $withProducts = false)
    {
        $data = [
            'id'          => $category->id,
            'name'        => $category->name,
            'slug'        => $category->slug,
            'description' => $category->description,
            'image'       => $category->image ? asset('storage/' . $category->image) : null,
            'is_active'   => $category->is_active,
            'parent_id'   => $category->parent_id,
            'children'    => $category->children->map(fn($child) => $this->formatCategory($child)),
        ];

        if ($withProducts) {
            $data['products'] = $category->products->map(fn($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'slug'          => $p->slug,
                'price'         => $p->price,
                'sale_price'    => $p->sale_price,
                'current_price' => $p->current_price,
                'is_on_sale'    => $p->is_on_sale,
                'thumbnail'     => $p->thumbnail ? asset('storage/' . $p->thumbnail) : null,
            ]);
        }

        return $data;
    }
}