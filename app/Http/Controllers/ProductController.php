<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const UPLOAD_DIRECTORY = 'uploads/products';

    /**
     * واجهة المتجر للمستخدمين.
     */
    public function index(Request $request): View
    {
        $name = is_string($request->query('name')) ? trim($request->query('name')) : '';
        $categoryId = $request->query('category_id');

        $sort = is_string($request->query('sort')) ? $request->query('sort') : 'newest';
        $sorts = ['newest', 'price_asc', 'price_desc', 'name'];

        if (! in_array($sort, $sorts, true)) {
            $sort = 'newest';
        }

        $products = Product::query()
            ->with('category')
            ->when($name !== '', function ($query) use ($name) {
                $query->search($name);
            })
            ->when(filled($categoryId) && is_numeric($categoryId), function ($query) use ($categoryId) {
                $query->where('category_id', (int) $categoryId);
            })
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->when($sort === 'newest', fn ($query) => $query->latest('id'))
            ->paginate(16)
            ->withQueryString();

        $categories = Category::has('products')
            ->withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->get();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'totalProducts' => Product::count(),
            'sort' => $sort,
        ]);
    }

    /**
     * صفحة تفاصيل القطعة في المتجر.
     */
    public function show(Product $product): View
    {
        $product->load(['category', 'images', 'approvedReviews.user']);

        return view('products.show', [
            'product' => $product,
            'reviews' => $product->approvedReviews,
            'averageRating' => round((float) $product->approvedReviews->avg('rating'), 1),
            'inWishlist' => Wishlist::query()
                ->where('user_id', auth()->id())
                ->where('product_id', $product->id)
                ->exists(),
        ]);
    }

    /**
     * لوحة إدارة المنتجات.
     */
    public function adminIndex(): View
    {
        $products = Product::query()
            ->with('category')
            ->latest('id')
            ->paginate(10);

        return view('admin.products.index', [
            'products' => $products,
            'categoriesCount' => Category::count(),
            'usersCount' => User::count(),
        ]);
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $gallery = $data['images'] ?? [];
        unset($data['images']);

        $data['image'] = $this->storeImage($request->file('image'));

        $product = Product::create($data);
        $this->storeGallery($product, $gallery);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تمت إضافة المنتج «'.$product->name.'» بنجاح.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $gallery = $data['images'] ?? [];
        unset($data['images']);

        $oldImage = $product->image;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $this->storeImage($request->file('image'));
            $data['image'] = $newImage;
        }

        $product->update($data);
        $this->storeGallery($product, $gallery);

        if ($newImage && $oldImage) {
            $this->deleteImage($oldImage);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تم تحديث المنتج «'.$product->name.'» بنجاح.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $image = $product->image;

        $product->load('images');

        foreach ($product->images as $galleryImage) {
            $this->deleteImage($galleryImage->path);
        }

        $product->delete();
        $this->deleteImage($image);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تم حذف المنتج «'.$name.'» بنجاح.');
    }

    /**
     * حذف صورة واحدة من معرض المنتج.
     */
    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless((int) $image->product_id === (int) $product->id, 404);

        $this->deleteImage($image->path);
        $image->delete();

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'تم حذف الصورة من معرض «'.$product->name.'».');
    }

    /**
     * @param  array<int, \Illuminate\Http\UploadedFile|null>  $files
     */
    private function storeGallery(Product $product, array $files): void
    {
        $order = (int) $product->images()->max('sort_order');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $this->storeImage($file),
                'sort_order' => ++$order,
            ]);
        }
    }

    /**
     * تخزين الصورة باسم آمن داخل مجلد الرفع العام.
     */
    private function storeImage(UploadedFile $file): string
    {
        $directory = public_path(self::UPLOAD_DIRECTORY);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $fileName = Str::uuid()->toString().'.'.$extension;

        $file->move($directory, $fileName);

        return $fileName;
    }

    /**
     * حذف صورة المنتج مع حماية من المسارات الخارجية.
     */
    private function deleteImage(?string $image): void
    {
        if (! $image) {
            return;
        }

        $path = public_path(self::UPLOAD_DIRECTORY.'/'.basename($image));

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
