<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_en',
        'description',
        'description_en',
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
     * الاسم بلغة الواجهة الحالية، مع الرجوع إلى الاسم العربي إن لم تُضف ترجمة.
     */
    public function displayName(): string
    {
        if (app()->getLocale() === 'en' && filled($this->name_en)) {
            return $this->name_en;
        }

        return (string) $this->name;
    }

    public function displayDescription(): ?string
    {
        if (app()->getLocale() === 'en' && filled($this->description_en)) {
            return $this->description_en;
        }

        return $this->description;
    }

    /**
     * بحث نصي في الاسم بالعربية والإنجليزية والوصف، مع ترتيب المطابقات الاسمية أولًا.
     */
    public function scopeSearch($query, string $term)
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        $like = '%'.$escaped.'%';

        return $query
            ->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('description_en', 'like', $like);
            })
            ->orderByRaw('CASE WHEN name LIKE ? OR name_en LIKE ? THEN 0 ELSE 1 END', [$like, $like]);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('approved', true)->latest('id');
    }

    /**
     * كل صور المنتج (المعرض ثم الصورة الرئيسية القديمة إن لم توجد صور بالمعرض).
     *
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        $urls = $this->images
            ->map(fn (ProductImage $image) => $image->url())
            ->filter()
            ->values()
            ->all();

        if ($urls === [] && ($main = $this->imageUrl()) !== null) {
            $urls[] = $main;
        }

        return $urls;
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
