<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * GET /cart
     * View current authenticated user's cart with calculated total.
     */
    public function index(Request $request)
    {
        $cart = Cart::with(['items.product.images'])
            ->firstOrCreate(['user_id' => $request->user()->id]);

        return response()->json([
            'message' => 'Cart fetched successfully',
            'cart' => $this->buildCartPayload($cart),
        ]);
    }

    /**
     * POST /cart/add
     * Add an item to cart or increase quantity if already exists.
     */
    public function add(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);

        $item = $cart->items()->where('product_id', $product->id)->first();

        if ($item) {
            $item->increment('quantity', $validated['quantity']);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $validated['quantity'],
            ]);
        }

        $cart->load(['items.product.images']);

        return response()->json([
            'message' => 'Item added to cart successfully',
            'cart' => $this->buildCartPayload($cart),
        ], 201);
    }

    /**
     * PUT /cart/items/{itemId}
     * Update quantity of one cart item.
     */
    public function updateItem(Request $request, string $itemId)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = Cart::where('user_id', $request->user()->id)->firstOrFail();
        $item = $cart->items()->where('id', $itemId)->firstOrFail();

        $item->update(['quantity' => $validated['quantity']]);
        $cart->load(['items.product.images']);

        return response()->json([
            'message' => 'Cart item updated successfully',
            'cart' => $this->buildCartPayload($cart),
        ]);
    }

    /**
     * DELETE /cart/items/{itemId}
     * Remove a single item from cart.
     */
    public function removeItem(Request $request, string $itemId)
    {
        $cart = Cart::where('user_id', $request->user()->id)->firstOrFail();
        $item = $cart->items()->where('id', $itemId)->firstOrFail();
        $item->delete();

        $cart->load(['items.product.images']);

        return response()->json([
            'message' => 'Cart item removed successfully',
            'cart' => $this->buildCartPayload($cart),
        ]);
    }

    /**
     * DELETE /cart/clear
     * Remove all items from current cart.
     */
    public function clear(Request $request)
    {
        $cart = Cart::where('user_id', $request->user()->id)->firstOrFail();
        $cart->items()->delete();
        $cart->load(['items.product.images']);

        return response()->json([
            'message' => 'Cart cleared successfully',
            'cart' => $this->buildCartPayload($cart),
        ]);
    }

    private function buildCartPayload(Cart $cart): array
    {
        $items = $cart->items->map(function ($item) {
            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->product?->name,
                'price' => (float) ($item->product?->price ?? 0),
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
                'primary_image_url' => $item->product?->primary_image_url,
            ];
        })->values();

        return [
            'id' => $cart->id,
            'items' => $items,
            'total' => $items->sum('subtotal'),
        ];
    }
}
