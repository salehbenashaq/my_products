<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    private const SORTS = ['newest', 'price_asc', 'price_desc', 'name'];

    /**
     * قائمة المنتجات مع بحث وفلترة وترتيب وتصفيح.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $name = is_string($request->query('name')) ? trim($request->query('name')) : '';
        $categoryId = $request->query('category_id');
        $sort = is_string($request->query('sort')) ? $request->query('sort') : 'newest';

        if (! in_array($sort, self::SORTS, true)) {
            $sort = 'newest';
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));

        $products = Product::query()
            ->with('category')
            ->when($name !== '', function ($query) use ($name) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $name);
                $query->where('name', 'like', '%'.$escaped.'%');
            })
            ->when(filled($categoryId) && is_numeric($categoryId), function ($query) use ($categoryId) {
                $query->where('category_id', (int) $categoryId);
            })
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->when($sort === 'newest', fn ($query) => $query->latest('id'))
            ->paginate($perPage);

        return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        $product->load('category');

        return new ProductResource($product);
    }
}
