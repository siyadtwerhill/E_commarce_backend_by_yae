<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * Process cart checkout and return created order with relations.
     *
     * @throws ValidationException
     * @throws ModelNotFoundException
     */
    public function process(int $userId, array $payload): Order
    {
        $cart = Cart::with(['items.product'])
            ->where('user_id', $userId)
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => ['Cart is empty'],
            ]);
        }

        return DB::transaction(function () use ($userId, $payload, $cart) {
            $order = Order::create([
                'user_id' => $userId,
                'order_number' => $this->generateOrderNumber(),
                'total_amount' => 0,
                'shipping_first_name' => $payload['shipping_first_name'],
                'shipping_last_name' => $payload['shipping_last_name'],
                'shipping_email' => $payload['shipping_email'],
                'shipping_address' => $payload['shipping_address'],
                'city' => $payload['city'],
                'state' => $payload['state'],
                'zip_code' => $payload['zip_code'],
                'phone' => $payload['phone'],
                'payment_method' => $payload['payment_method'],
                'payment_status' => 'pending',
                'status' => 'pending',
            ]);

            $total = 0;

            foreach ($cart->items as $item) {
                $product = $item->product;
                $quantity = $item->quantity;

                if (!$product || $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for product ID {$item->product_id}."],
                    ]);
                }

                $price = (float) $product->price;
                $subtotal = $price * $quantity;
                $total += $subtotal;

                $order->items()->create([
                    'product_id' => $product->id,
                    'vendor_id' => $product->vendor_id,
                    'product_name' => $product->name,
                    'price' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ]);

                $product->decrement('stock', $quantity);
            }

            $order->update(['total_amount' => $total]);

            $cart->items()->delete();
            $cart->delete();

            return $order->fresh()->load(['items.product.images']);
        });
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-' . now()->format('YmdHis') . '-' . random_int(1000, 9999);
    }
}
