<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductController extends Controller
{
    /**
     * GET /products — List all products (Admin)
     */
    public function index(Request $request)
    {
        $products = Product::with(['vendor.user', 'category', 'images'])
            ->latest()
            ->get();

        return response()->json([
            'message'  => 'Products fetched successfully',
            'products' => $products,
        ]);
    }

    /**
     * POST /products — Create a product (Vendor)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'   => 'nullable|exists:categories,id',
            'name'          => 'required|string|max:255',
            'description'   => 'nullable|string',
            'price'         => 'required|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'stock'         => 'required|integer|min:0',
            'status'        => 'in:active,draft,archived',
            'is_featured'   => 'boolean',
        ] + $this->imageValidationRules());

        $vendor = $request->user()->vendor;

        if (!$vendor) {
            return response()->json(['message' => 'Vendor profile not found'], 404);
        }

        try {
            $product = DB::transaction(function () use ($validated, $vendor, $request) {
                $product = Product::create([
                    ...$validated,
                    'vendor_id' => $vendor->id,
                    'slug'      => Str::slug($validated['name']) . '-' . Str::random(5),
                ]);

                $this->persistUploadedImages($product, $request->file('images', []), false);

                return $product;
            });

            return response()->json([
                'message' => 'Product created successfully',
                'product' => $product->fresh()->load(['vendor.user', 'category', 'images']),
            ], 201);
        } catch (Throwable $e) {
            Log::error('Product create failed', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Failed to create product',
            ], 500);
        }
    }

    /**
     * GET /products/{id} — Show single product
     */
    public function show(string $id)
    {
        $product = Product::with(['vendor.user', 'category', 'images'])->findOrFail($id);

        return response()->json([
            'message' => 'Product fetched successfully',
            'product' => $product,
        ]);
    }

    /**
     * PUT /products/{id} — Update product (Admin or owning Vendor)
     */
    public function update(Request $request, string $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id'   => 'nullable|exists:categories,id',
            'name'          => 'sometimes|string|max:255',
            'description'   => 'nullable|string',
            'price'         => 'sometimes|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'stock'         => 'sometimes|integer|min:0',
            'status'        => 'in:active,draft,archived',
            'is_featured'   => 'boolean',
        ] + $this->imageValidationRules());

        try {
            DB::transaction(function () use ($product, $validated, $request) {
                $product->update($validated);

                // If new images are sent on update, replace old ones.
                if ($request->hasFile('images')) {
                    $this->deleteAllProductImages($product);
                    $this->persistUploadedImages($product, $request->file('images', []), false);
                }
            });

            return response()->json([
                'message' => 'Product updated successfully',
                'product' => $product->fresh()->load(['vendor.user', 'category', 'images']),
            ]);
        } catch (Throwable $e) {
            Log::error('Product update failed', ['product_id' => $product->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Failed to update product',
            ], 500);
        }
    }

    /**
     * DELETE /products/{id} — Delete product (Admin)
     */
    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        try {
            DB::transaction(function () use ($product) {
                $this->deleteAllProductImages($product);
                $product->delete();
            });

            return response()->json(['message' => 'Product deleted successfully']);
        } catch (Throwable $e) {
            Log::error('Product delete failed', ['product_id' => $product->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Failed to delete product',
            ], 500);
        }
    }

    /**
     * GET /products/by-status/{status} — Filter by status (Admin)
     */
    public function byStatus(string $status)
    {
        $products = Product::with(['vendor.user', 'category', 'images'])
            ->where('status', $status)
            ->latest()
            ->get();

        return response()->json([
            'message'  => 'Products fetched',
            'products' => $products,
        ]);
    }

    /**
     * POST /products/{id}/images — Add more images to product.
     */
    public function uploadImages(Request $request, string $id)
    {
        $product = Product::with('images')->findOrFail($id);

        $request->validate($this->imageValidationRules(true));

        try {
            DB::transaction(function () use ($product, $request) {
                $this->persistUploadedImages($product, $request->file('images', []), true);
            });

            return response()->json([
                'message' => 'Images uploaded successfully',
                'product' => $product->fresh()->load(['vendor.user', 'category', 'images']),
            ]);
        } catch (Throwable $e) {
            Log::error('Product image upload failed', ['product_id' => $product->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Failed to upload product images',
            ], 500);
        }
    }

    /**
     * PUT /products/{id}/images — Replace all existing images with new set.
     */
    public function updateImages(Request $request, string $id)
    {
        $product = Product::with('images')->findOrFail($id);

        $request->validate($this->imageValidationRules(true));

        try {
            DB::transaction(function () use ($product, $request) {
                $this->deleteAllProductImages($product);
                $this->persistUploadedImages($product, $request->file('images', []), false);
            });

            return response()->json([
                'message' => 'Images updated successfully',
                'product' => $product->fresh()->load(['vendor.user', 'category', 'images']),
            ]);
        } catch (Throwable $e) {
            Log::error('Product image update failed', ['product_id' => $product->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Failed to update product images',
            ], 500);
        }
    }

    /**
     * DELETE /products/{id}/images/{imageId} — Delete a single product image.
     */
    public function deleteImage(string $id, string $imageId)
    {
        $product = Product::with('images')->findOrFail($id);
        $image = $product->images()->findOrFail($imageId);

        try {
            DB::transaction(function () use ($product, $image) {
                Storage::disk('public')->delete($image->image_path);
                $deletedWasPrimary = $image->is_primary;
                $image->delete();

                if ($deletedWasPrimary) {
                    $nextImage = $product->images()->orderBy('sort_order')->first();
                    if ($nextImage) {
                        $nextImage->update(['is_primary' => true]);
                    }
                }
            });

            return response()->json([
                'message' => 'Image deleted successfully',
                'product' => $product->fresh()->load(['vendor.user', 'category', 'images']),
            ]);
        } catch (Throwable $e) {
            Log::error('Product image delete failed', [
                'product_id' => $product->id,
                'image_id' => $imageId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to delete product image',
            ], 500);
        }
    }

    /**
     * Shared validation rules for image upload endpoints.
     */
    private function imageValidationRules(bool $required = false): array
    {
        return [
            'images'   => ($required ? 'required' : 'nullable') . '|array|min:1',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:4096',
        ];
    }

    /**
     * Save uploaded files and create product_images records.
     */
    private function persistUploadedImages(Product $product, array $uploadedImages, bool $append): void
    {
        $currentMaxOrder = (int) ($product->images()->max('sort_order') ?? 0);
        $hasPrimary = $product->images()->where('is_primary', true)->exists();

        foreach ($uploadedImages as $index => $image) {
            // Required by spec: store in "products" directory on public disk.
            $storedPath = $image->store('products', 'public');

            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $storedPath,
                // First uploaded image becomes primary if none exists.
                'is_primary' => !$hasPrimary && $index === 0,
                'sort_order' => $append ? ($currentMaxOrder + $index + 1) : ($index + 1),
            ]);
        }
    }

    /**
     * Remove product images from storage and DB.
     */
    private function deleteAllProductImages(Product $product): void
    {
        $productImages = $product->images()->get();

        foreach ($productImages as $productImage) {
            Storage::disk('public')->delete($productImage->image_path);
        }

        $product->images()->delete();
    }
}