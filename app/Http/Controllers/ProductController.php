<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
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
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $name);
                $query->where('name', 'like', '%'.$escaped.'%');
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
        $product->load('category');

        return view('products.show', ['product' => $product]);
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
        $data['image'] = $this->storeImage($request->file('image'));

        $product = Product::create($data);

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
        $oldImage = $product->image;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $this->storeImage($request->file('image'));
            $data['image'] = $newImage;
        }

        $product->update($data);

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

        $product->delete();
        $this->deleteImage($image);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تم حذف المنتج «'.$name.'» بنجاح.');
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
