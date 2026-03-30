<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;

class CartService
{
    // ── Add item to cart ──────────────────────────────────────
    public function add($user, $productId, $variantId = null, $quantity = 1)
    {
        // Check product exists and is active
        $product = Product::where('id', $productId)
                          ->where('is_active', true)
                          ->first();

        if (!$product) {
            return ['success' => false, 'message' => 'Product not found'];
        }

        // Check variant if provided
        $variant = null;
        if ($variantId) {
            $variant = ProductVariant::where('id', $variantId)
                                     ->where('product_id', $productId)
                                     ->first();
            if (!$variant) {
                return ['success' => false, 'message' => 'Variant not found'];
            }
        }

        // Check stock
        $availableStock = $variant ? $variant->stock : $product->stock;
        if ($availableStock < $quantity) {
            return [
                'success' => false,
                'message' => "Only {$availableStock} items available in stock"
            ];
        }

        // Check if already in cart
        $cartItem = CartItem::where('user_id', $user->id)
                            ->where('product_id', $productId)
                            ->where('variant_id', $variantId)
                            ->first();

        if ($cartItem) {
            // Check stock for new total quantity
            $newQuantity = $cartItem->quantity + $quantity;
            if ($availableStock < $newQuantity) {
                return [
                    'success' => false,
                    'message' => "Only {$availableStock} items available in stock"
                ];
            }
            $cartItem->update(['quantity' => $newQuantity]);
        } else {
            $cartItem = CartItem::create([
                'user_id'    => $user->id,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity'   => $quantity,
            ]);
        }

        return ['success' => true, 'cartItem' => $cartItem];
    }

    // ── Get cart with totals ──────────────────────────────────
    public function getCart($user)
    {
        $items = CartItem::with(['product.images', 'variant'])
                         ->where('user_id', $user->id)
                         ->get();

        $subtotal = $items->sum(fn($item) => $item->subtotal);

        return [
            'items'    => $items,
            'subtotal' => round($subtotal, 2),
            'count'    => $items->sum('quantity'),
        ];
    }

    // ── Update quantity ───────────────────────────────────────
    public function update($user, $cartItem, $quantity)
    {
        // Verify cart item belongs to user
        if ($cartItem->user_id !== $user->id) {
            return ['success' => false, 'message' => 'Unauthorized'];
        }

        // Check stock
        $product  = $cartItem->product;
        $variant  = $cartItem->variant;
        $stock    = $variant ? $variant->stock : $product->stock;

        if ($stock < $quantity) {
            return [
                'success' => false,
                'message' => "Only {$stock} items available"
            ];
        }

        $cartItem->update(['quantity' => $quantity]);
        return ['success' => true, 'cartItem' => $cartItem];
    }

    // ── Remove item ───────────────────────────────────────────
    public function remove($user, $cartItem)
    {
        if ($cartItem->user_id !== $user->id) {
            return ['success' => false, 'message' => 'Unauthorized'];
        }
        $cartItem->delete();
        return ['success' => true];
    }
  
    // ── Clear cart ────────────────────────────────────────────
    public function clear($user)
    {
        CartItem::where('user_id', $user->id)->delete();
        return ['success' => true];
    }

    // ── Format cart item ──────────────────────────────────────
    public function formatItem($item)
    {
        return [
            'id'       => $item->id,
            'quantity' => $item->quantity,
            'subtotal' => $item->subtotal,
            'product'  => [
                'id'            => $item->product->id,
                'name'          => $item->product->name,
                'price'         => $item->product->price,
                'current_price' => $item->product->current_price,
                'thumbnail'     => $item->product->thumbnail
                    ? asset('storage/' . $item->product->thumbnail)
                    : null,
            ],
            'variant' => $item->variant ? [
                'id'               => $item->variant->id,
                'name'             => $item->variant->name,
                'value'            => $item->variant->value,
                'price_adjustment' => $item->variant->price_adjustment,
            ] : null,
        ];
    }
}