<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * GET /orders
     * Return authenticated user's order history.
     */
    public function index(Request $request)
    {
        $orders = Order::with(['items.product.images'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Orders fetched successfully',
            'orders' => $orders,
        ]);
    }

    /**
     * GET /orders/{id}
     * Return one order only if it belongs to the authenticated user.
     */
    public function show(Request $request, string $id)
    {
        $order = Order::with(['items.product.images'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'message' => 'Order fetched successfully',
            'order' => $order,
        ]);
    }
    public function adminIndex()
    {
        $orders = Order::with(['user', 'items.product'])
            ->latest()
            ->get();

        return response()->json([
            'orders' => $orders
        ]);
    }

}
