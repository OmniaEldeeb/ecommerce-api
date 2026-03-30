<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    protected $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    // ── Get cart ──────────────────────────────────────────────
    public function index(Request $request)
    {
        $cart = $this->cartService->getCart($request->user());

        return response()->json([
            'result'   => true,
            'items'    => $cart['items']->map(
                fn($item) => $this->cartService->formatItem($item)
            ),
            'subtotal' => $cart['subtotal'],
            'count'    => $cart['count'],
        ]);
    }

    // ── Add to cart ───────────────────────────────────────────
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'quantity'   => 'integer|min:1|max:100',
        ]);

        $result = $this->cartService->add(
            $request->user(),
            $request->product_id,
            $request->variant_id,
            $request->quantity ?? 1
        );

        if (!$result['success']) {
            return response()->json([
                'result'  => false,
                'message' => $result['message'],
            ], 422);
        }

        // Return updated cart
        $cart = $this->cartService->getCart($request->user());

        return response()->json([
            'result'   => true,
            'message'  => 'Item added to cart',
            'items'    => $cart['items']->map(
                fn($item) => $this->cartService->formatItem($item)
            ),
            'subtotal' => $cart['subtotal'],
            'count'    => $cart['count'],
        ]);
    }

    // ── Update quantity ───────────────────────────────────────
    public function update(Request $request, CartItem $cartItem)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:100',
        ]);

        $result = $this->cartService->update(
            $request->user(),
            $cartItem,
            $request->quantity
        );

        if (!$result['success']) {
            return response()->json([
                'result'  => false,
                'message' => $result['message'],
            ], 422);
        }

        $cart = $this->cartService->getCart($request->user());

        return response()->json([
            'result'   => true,
            'message'  => 'Cart updated',
            'items'    => $cart['items']->map(
                fn($item) => $this->cartService->formatItem($item)
            ),
            'subtotal' => $cart['subtotal'],
            'count'    => $cart['count'],
        ]);
    }

    // ── Remove item ───────────────────────────────────────────
    public function remove(Request $request, CartItem $cartItem)
    {
        $result = $this->cartService->remove($request->user(), $cartItem);

        if (!$result['success']) {
            return response()->json([
                'result'  => false,
                'message' => $result['message'],
            ], 422);
        }

        $cart = $this->cartService->getCart($request->user());

        return response()->json([
            'result'   => true,
            'message'  => 'Item removed from cart',
            'items'    => $cart['items']->map(
                fn($item) => $this->cartService->formatItem($item)
            ),
            'subtotal' => $cart['subtotal'],
            'count'    => $cart['count'],
        ]);
    }

    // ── Clear cart ────────────────────────────────────────────
    public function clear(Request $request)
    {
        $this->cartService->clear($request->user());

        return response()->json([
            'result'  => true,
            'message' => 'Cart cleared',
            'items'   => [],
            'subtotal'=> 0,
            'count'   => 0,
        ]);
    }
}