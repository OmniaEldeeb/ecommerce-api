<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // ── Public: List all products ─────────────────────────────
    public function index(Request $request)
    {
        $query = Product::with(['category', 'images'])
            ->where('is_active', true);

        // Filter by category
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by price range
        if ($request->min_price) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->max_price) {
            $query->where('price', '<=', $request->max_price);
        }

        // Filter featured
        if ($request->featured) {
            $query->where('is_featured', true);
        }

        // Sort
        $sortBy  = $request->sort_by ?? 'created_at';
        $sortDir = $request->sort_dir ?? 'desc';
        $query->orderBy($sortBy, $sortDir);

        $products = $query->paginate($request->per_page ?? 15);

        return response()->json([
            'result'   => true,
            'products' => $products->map(fn($p) => $this->formatProduct($p)),
            'pagination' => [
                'total'        => $products->total(),
                'per_page'     => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page'    => $products->lastPage(),
            ],
        ]);
    }

    // ── Public: Show single product ───────────────────────────
    public function show(Product $product)
    {
        $product->load(['category', 'images', 'variants', 'reviews.user']);

        return response()->json([
            'result'  => true,
            'product' => $this->formatProduct($product, true),
        ]);
    }

    // ── Public: Search products ───────────────────────────────
    public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $products = Product::with(['category', 'images'])
            ->where('is_active', true)
            ->where(function($query) use ($request) {
                $query->where('name', 'like', '%' . $request->q . '%')
                      ->orWhere('description', 'like', '%' . $request->q . '%');
            })
            ->paginate(15);

        return response()->json([
            'result'   => true,
            'query'    => $request->q,
            'products' => $products->map(fn($p) => $this->formatProduct($p)),
            'pagination' => [
                'total'        => $products->total(),
                'per_page'     => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page'    => $products->lastPage(),
            ],
        ]);
    }

    // ── Admin: Create product ─────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'category_id'  => 'required|exists:categories,id',
            'name'         => 'required|string|max:255',
            'description'  => 'nullable|string',
            'price'        => 'required|numeric|min:0',
            'sale_price'   => 'nullable|numeric|min:0|lt:price',
            'stock'        => 'required|integer|min:0',
            'sku'          => 'nullable|string|unique:products',
            'is_active'    => 'boolean',
            'is_featured'  => 'boolean',
            'thumbnail'    => 'nullable|image|max:2048',
            'images.*'     => 'nullable|image|max:2048',
        ]);

        $data = $request->only([
            'category_id', 'name', 'description', 'price',
            'sale_price', 'stock', 'sku', 'is_active', 'is_featured'
        ]);

        // Save thumbnail
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')
                                         ->store('products/thumbnails', 'public');
        }

        $product = Product::create($data);

        // Save additional images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image'      => $image->store('products/images', 'public'),
                    'sort_order' => $index,
                    'is_primary' => $index === 0,
                ]);
            }
        }

        return response()->json([
            'result'  => true,
            'message' => 'Product created successfully',
            'product' => $this->formatProduct($product->load(['category', 'images'])),
        ], 201);
    }

    // ── Admin: Update product ─────────────────────────────────
    public function update(Request $request, Product $product)
    {
        $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'name'        => 'sometimes|string|max:255',
            'price'       => 'sometimes|numeric|min:0',
            'sale_price'  => 'nullable|numeric|min:0',
            'stock'       => 'sometimes|integer|min:0',
            'sku'         => 'nullable|string|unique:products,sku,' . $product->id,
            'thumbnail'   => 'nullable|image|max:2048',
            'images.*'    => 'nullable|image|max:2048',
        ]);

        $data = $request->only([
            'category_id', 'name', 'description', 'price',
            'sale_price', 'stock', 'sku', 'is_active', 'is_featured'
        ]);

        if ($request->hasFile('thumbnail')) {
            if ($product->thumbnail) {
                Storage::disk('public')->delete($product->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')
                                         ->store('products/thumbnails', 'public');
        }

        $product->update($data);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image'      => $image->store('products/images', 'public'),
                    'sort_order' => $product->images()->count() + $index,
                    'is_primary' => false,
                ]);
            }
        }

        return response()->json([
            'result'  => true,
            'message' => 'Product updated successfully',
            'product' => $this->formatProduct($product->load(['category', 'images'])),
        ]);
    }

    // ── Admin: Delete product ─────────────────────────────────
    public function destroy(Product $product)
    {
        // Delete all images from storage
        if ($product->thumbnail) {
            Storage::disk('public')->delete($product->thumbnail);
        }

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->image);
        }

        $product->delete();

        return response()->json([
            'result'  => true,
            'message' => 'Product deleted successfully',
        ]);
    }

    // ── Format product ────────────────────────────────────────
    private function formatProduct($product, $detailed = false)
    {
        $data = [
            'id'               => $product->id,
            'name'             => $product->name,
            'slug'             => $product->slug,
            'price'            => $product->price,
            'sale_price'       => $product->sale_price,
            'current_price'    => $product->current_price,
            'is_on_sale'       => $product->is_on_sale,
            'discount_percent' => $product->discount_percent,
            'stock'            => $product->stock,
            'is_active'        => $product->is_active,
            'is_featured'      => $product->is_featured,
            'thumbnail'        => $product->thumbnail
                                    ? asset('storage/' . $product->thumbnail)
                                    : null,
            'category'         => $product->category ? [
                'id'   => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'images'           => $product->images->map(fn($img) => [
                'id'         => $img->id,
                'url'        => asset('storage/' . $img->image),
                'is_primary' => $img->is_primary,
                'sort_order' => $img->sort_order,
            ]),
        ];

        if ($detailed) {
            $data['description'] = $product->description;
            $data['sku']         = $product->sku;
            $data['variants']    = $product->variants->map(fn($v) => [
                'id'               => $v->id,
                'name'             => $v->name,
                'value'            => $v->value,
                'price_adjustment' => $v->price_adjustment,
                'final_price'      => $v->final_price,
                'stock'            => $v->stock,
                'sku'              => $v->sku,
            ]);
            $data['reviews']          = $product->reviews
                ->where('is_approved', true)
                ->map(fn($r) => [
                    'id'      => $r->id,
                    'rating'  => $r->rating,
                    'title'   => $r->title,
                    'body'    => $r->body,
                    'user'    => $r->user->name,
                    'date'    => $r->created_at->format('Y-m-d'),
                ]);
            $data['average_rating'] = $product->average_rating;
            $data['reviews_count']  = $product->reviews
                ->where('is_approved', true)->count();
        }

        return $data;
    }
}