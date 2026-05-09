<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'parent_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    /** Products directly in this category */
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /** Parent category (if this is a subcategory) */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /** Child subcategories */
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Auto-generate slug from name if not provided */
    public static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }
}