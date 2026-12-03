<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'path',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * رابط الصورة إن وُجد الملف فعليًا، وإلا null.
     */
    public function url(): ?string
    {
        if (! $this->path) {
            return null;
        }

        $name = basename($this->path);

        if (! is_file(public_path('uploads/products/'.$name))) {
            return null;
        }

        return asset('uploads/products/'.$name);
    }
}
