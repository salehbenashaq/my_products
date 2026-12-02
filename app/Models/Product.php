<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'image',
        'price',
        'stock',
        'category_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * رابط الصورة إن وُجد الملف فعلياً، وإلا null.
     */
    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        $name = basename($this->image);

        if (! is_file(public_path('uploads/products/'.$name))) {
            return null;
        }

        return asset('uploads/products/'.$name);
    }
}
