<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkoutService)
    {
    }

    /**
     * POST /checkout
     * Convert current cart into immutable order + order_items snapshot.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'shipping_first_name' => 'required|string|max:100',
            'shipping_last_name' => 'required|string|max:100',
            'shipping_email' => 'required|email|max:255',
            'shipping_address' => 'required|string|max:255',
            'city' => 'required|string|max:120',
            'state' => 'required|string|max:120',
            'zip_code' => 'required|string|max:20',
            'phone' => 'required|string|max:30',
            'payment_method' => 'required|in:cod,card,bank_transfer',
        ]);

        try {
            $order = $this->checkoutService->process((int) $request->user()->id, $validated);

            return response()->json([
                'message' => 'Checkout completed successfully',
                'order' => $order,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Checkout validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            Log::error('Checkout failed', [
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Checkout failed. Please try again.',
            ], 500);
        }
    }
}
