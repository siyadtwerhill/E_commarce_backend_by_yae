<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE   = 'active';
    public const STATUS_DRAFT    = 'draft';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'vendor_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'compare_price',
        'stock',
        'status',
        'is_featured',
    ];

    protected $casts = [
        'price'       => 'decimal:2',
        'compare_price' => 'decimal:2',
        'is_featured' => 'boolean',
        'stock'       => 'integer',
    ];

    protected $appends = [
        'image_urls',
        'primary_image_url',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Product has many related images in separate table.
     */
    public function images()
    {
        return $this->hasMany(\App\Models\ProductImage::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name) . '-' . Str::random(5);
            }
        });
    }

    /** Scopes */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function getImageUrlsAttribute(): array
    {
        return $this->images
            ->map(fn ($image) => $image->image_url)
            ->values()
            ->all();
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $primary = $this->images->firstWhere('is_primary', true);

        return $primary?->image_url;
    }
}