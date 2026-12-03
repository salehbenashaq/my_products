<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * رفع أكثر من صورة للمنتج: صفوف product_images وحذف الملفات فعليًا من القرص.
 */
class ProductImagesTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> ملفات مؤقتة أو مرفوعة نحذفها بعد الاختبار */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'مدير',
            'email' => 'admin-'.uniqid().'@example.test',
            'password' => 'secret',
            'is_admin' => true,
        ]);
    }

    private function makeCategory(): Category
    {
        return Category::create(['name' => 'فئة-'.uniqid()]);
    }

    /**
     * صورة PNG حقيقية صغيرة (بكسلة واحدة) بلا حاجة إلى امتداد GD.
     */
    private function fakeImage(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img').'.png';

        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        $this->files[] = $path;

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function uploadedPath(string $storedName): string
    {
        $path = public_path('uploads/products/'.basename($storedName));

        $this->files[] = $path;

        return $path;
    }

    public function test_admin_can_upload_multiple_images_and_delete_their_files(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'منتج بصور متعددة',
            'description' => 'اختبار صور',
            'price' => 100,
            'stock' => 3,
            'category_id' => $category->id,
            'image' => $this->fakeImage('cover.png'),
            'images' => [
                $this->fakeImage('gallery-1.png'),
                $this->fakeImage('gallery-2.png'),
                $this->fakeImage('gallery-3.png'),
            ],
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'منتج بصور متعددة')->firstOrFail();

        $this->assertSame(3, $product->images()->count());
        $this->assertFileExists($this->uploadedPath($product->image));

        foreach ($product->images as $image) {
            $this->assertFileExists($this->uploadedPath($image->path));
        }

        // حذف صورة واحدة: الصف يختفي والملف يُحذف من القرص.
        $removed = $product->images()->orderBy('id')->firstOrFail();
        $removedFile = $this->uploadedPath($removed->path);

        $this->actingAs($admin)
            ->delete(route('admin.products.images.destroy', [$product, $removed]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseMissing('product_images', ['id' => $removed->id]);
        $this->assertFileDoesNotExist($removedFile);
        $this->assertSame(2, ProductImage::where('product_id', $product->id)->count());

        // حذف المنتج: بقية ملفات المعرض والغلاف تُحذف، والصفوف تُحذف تتابعيًا.
        $remaining = $product->images()->get()->map(fn (ProductImage $image) => $this->uploadedPath($image->path))->all();
        $coverFile = $this->uploadedPath($product->image);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertSame(0, ProductImage::where('product_id', $product->id)->count());

        foreach ($remaining as $file) {
            $this->assertFileDoesNotExist($file);
        }

        $this->assertFileDoesNotExist($coverFile);
    }

    public function test_gallery_limit_and_mime_are_validated(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();

        $tooMany = [];

        for ($i = 0; $i < 7; $i++) {
            $tooMany[] = $this->fakeImage('gallery-'.$i.'.png');
        }

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'منتج بمصور زائدة',
            'price' => 100,
            'stock' => 3,
            'category_id' => $category->id,
            'image' => $this->fakeImage('cover.png'),
            'images' => $tooMany,
        ])->assertSessionHasErrors('images');

        $this->assertSame(0, Product::where('name', 'منتج بمصور زائدة')->count());

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'منتج بملف ليس صورة',
            'price' => 100,
            'stock' => 3,
            'category_id' => $category->id,
            'image' => $this->fakeImage('cover.png'),
            'images' => [UploadedFile::fake()->create('notes.txt', 5, 'text/plain')],
        ])->assertSessionHasErrors('images.0');

        $this->assertSame(0, Product::where('name', 'منتج بملف ليس صورة')->count());
    }
}
