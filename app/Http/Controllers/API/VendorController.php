<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    /**
     * GET /vendor/orders
     * Return only order items that belong to the authenticated vendor.
     */
    public function orders(Request $request)
    {
        $vendor = $request->user()->vendor;

        if (!$vendor) {
            return response()->json([
                'message' => 'Vendor profile not found',
            ], 404);
        }

        $orderItems = OrderItem::with(['order', 'product.images'])
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->get()
            ->map(function ($item) {
                return [
                    'order_id' => $item->order_id,
                    'order_number' => $item->order?->order_number,
                    'order_status' => $item->order?->status,
                    'payment_status' => $item->order?->payment_status,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'price' => (float) $item->price,
                    'subtotal' => (float) $item->subtotal,
                    'primary_image_url' => $item->product?->primary_image_url,
                    'ordered_at' => $item->created_at,
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Vendor orders fetched successfully',
            'vendor_id' => $vendor->id,
            'total_revenue' => $orderItems->sum('subtotal'),
            'total_items' => $orderItems->count(),
            'orders' => $orderItems,
        ]);
    }

    public function index()
    {
        $vendors = Vendor::with('user')->get();
        return response()->json($vendors);
    }

    /**
     * Deny vendor access: mark profile rejected and demote user to customer (Admin only).
     */
    public function reject(string $id)
    {
        $vendor = Vendor::with('user')->findOrFail($id);

        if ($vendor->status === Vendor::STATUS_REJECTED) {
            return response()->json([
                'message' => 'Vendor is already rejected',
            ], 400);
        }

        $vendor->update(['status' => Vendor::STATUS_REJECTED]);

        $user = $vendor->user;
        if ($user && $user->role === User::ROLE_VENDOR) {
            $user->update(['role' => User::ROLE_CUSTOMER]);
        }

        return response()->json([
            'message' => 'Vendor rejected successfully',
            'vendor' => $vendor->fresh(),
            'user' => $user?->fresh(),
        ]);
    }

    /**
     * Temporarily block vendor portal access; user keeps vendor role (Admin only).
     */
    public function suspend(string $id)
    {
        $vendor = Vendor::with('user')->findOrFail($id);

        if ($vendor->status === Vendor::STATUS_SUSPENDED) {
            return response()->json([
                'message' => 'Vendor is already suspended',
            ], 400);
        }

        if ($vendor->status === Vendor::STATUS_REJECTED) {
            return response()->json([
                'message' => 'Rejected vendors cannot be suspended',
            ], 400);
        }

        $vendor->update(['status' => Vendor::STATUS_SUSPENDED]);

        return response()->json([
            'message' => 'Vendor suspended successfully',
            'vendor' => $vendor->fresh(),
            'user' => $vendor->user?->fresh(),
        ]);
    }

    /**
     * Restore a suspended vendor to active (Admin only).
     */
    public function activate(string $id)
    {
        $vendor = Vendor::with('user')->findOrFail($id);

        if ($vendor->status === Vendor::STATUS_APPROVED) {
            return response()->json([
                'message' => 'Vendor is already active',
            ], 400);
        }

        if ($vendor->status !== Vendor::STATUS_SUSPENDED) {
            return response()->json([
                'message' => 'Only suspended vendors can be reactivated here. For rejected accounts, promote the user again with make-vendor.',
            ], 400);
        }

        $vendor->update(['status' => Vendor::STATUS_APPROVED]);

        return response()->json([
            'message' => 'Vendor reactivated successfully',
            'vendor' => $vendor->fresh(),
            'user' => $vendor->user?->fresh(),
        ]);
    }
    /**
     * 📦 Get current vendor profile
     */
    public function me(Request $request)
    {
        $user = $request->user();

        $vendor = $user->vendor;

        if (!$vendor) {
            return response()->json([
                'message' => 'Vendor profile not found'
            ], 404);
        }

        if ($vendor->status === Vendor::STATUS_SUSPENDED) {
            return response()->json([
                'message' => 'Vendor account is suspended',
            ], 403);
        }

        if ($vendor->status === Vendor::STATUS_REJECTED) {
            return response()->json([
                'message' => 'Vendor account is not active',
            ], 403);
        }

        return response()->json([
            'message' => 'Vendor profile fetched successfully',
            'vendor' => $vendor,
            'user' => $user
        ]);
    }

    /**
     * ✏️ Update vendor business info
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $vendor = $user->vendor;

        if (!$vendor) {
            return response()->json([
                'message' => 'Vendor profile not found'
            ], 404);
        }

        if ($vendor->status === Vendor::STATUS_SUSPENDED) {
            return response()->json([
                'message' => 'Vendor account is suspended',
            ], 403);
        }

        if ($vendor->status === Vendor::STATUS_REJECTED) {
            return response()->json([
                'message' => 'Vendor account is not active',
            ], 403);
        }

        $validated = $request->validate([
            'business_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
        ]);

        $vendor->update($validated);

        return response()->json([
            'message' => 'Vendor updated successfully',
            'vendor' => $vendor
        ]);
    }
}
