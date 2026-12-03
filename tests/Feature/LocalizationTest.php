<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * الصفحات الأساسية في المتجر لا تحتوي نصوص واجهة عربية عند اختيار الإنجليزية.
 * (أسماء المنتجات والفئات وأسماء المستخدمين بيانات من قاعدة البيانات، لا واجهة.)
 */
class LocalizationTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Buyer',
            'email' => 'buyer-'.uniqid().'@example.test',
            'password' => 'secret',
        ]);
    }

    private function makeProduct(int $stock = 5): Product
    {
        $category = Category::create(['name' => 'Category']);

        return Product::create([
            'name' => 'Test Piece',
            'description' => 'A test description.',
            'price' => 100,
            'category_id' => $category->id,
            'stock' => $stock,
        ]);
    }

    private function makeOrder(User $user): Order
    {
        $order = Order::create([
            'user_id' => $user->id,
            'customer_name' => 'Buyer',
            'phone' => '0500000000',
            'city' => 'Riyadh',
            'address' => 'King Street',
            'subtotal' => 100,
            'discount' => 0,
            'shipping' => 25,
            'total' => 125,
            'status' => 'pending',
        ]);

        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Test Piece',
            'unit_price' => 100,
            'quantity' => 1,
            'line_total' => 100,
        ]);

        return $order;
    }

    public function test_english_storefront_pages_show_no_arabic_interface_labels(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        $order = $this->makeOrder($user);

        Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);

        $arabicLabels = [
            'المجموعة',
            'سلة المشتريات',
            'ملخص الطلب',
            'إتمام الطلب',
            'بيانات التوصيل',
            'تأكيد الطلب',
            'طلباتي',
            'المفضلة',
            'تقييمات المشترين',
            'نفدت الكمية',
            'أضف إلى السلة',
            'المجموع الفرعي',
            'التوصيل',
            'الإجمالي',
            'ريال',
            'حالة الطلب',
        ];

        $pages = [
            route('products.index'),
            route('products.show', $product),
            route('cart.index'),
            route('checkout.create'),
            route('orders.index'),
            route('orders.show', $order),
            route('wishlist.index'),
        ];

        foreach ($pages as $url) {
            $response = $this->actingAs($user)
                ->withSession(['locale' => 'en'])
                ->get($url)
                ->assertOk();

            $html = $response->getContent();

            foreach ($arabicLabels as $label) {
                $this->assertStringNotContainsString(
                    $label,
                    $html,
                    "النص العربي «{$label}» ظهر في الصفحة الإنجليزية {$url}"
                );
            }
        }

        $this->actingAs($user)->withSession(['locale' => 'en'])
            ->get(route('cart.index'))
            ->assertSee('Shopping cart')
            ->assertSee('Order summary');

        $this->actingAs($user)->withSession(['locale' => 'en'])
            ->get(route('products.index'))
            ->assertSee('Collection')
            ->assertSee('Search');
    }

    public function test_arabic_remains_the_default_interface_language(): void
    {
        $user = $this->makeUser();
        CartItem::create(['user_id' => $user->id, 'product_id' => $this->makeProduct()->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertSee('سلة المشتريات')
            ->assertSee('ملخص الطلب');
    }
}
