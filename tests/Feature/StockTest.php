<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(bool $admin = false): User
    {
        return User::create([
            'name' => $admin ? 'مدير' : 'مشترٍ',
            'email' => ($admin ? 'admin-' : 'buyer-').uniqid().'@example.test',
            'password' => 'secret',
            'is_admin' => $admin,
        ]);
    }

    private function makeProduct(int $stock): Product
    {
        $category = Category::create(['name' => 'فئة-'.uniqid()]);

        return Product::create([
            'name' => 'قطعة-'.uniqid(),
            'price' => 100,
            'category_id' => $category->id,
            'stock' => $stock,
        ]);
    }

    private function seedCart(User $user, int $productId, int $quantity): void
    {
        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $productId,
            'quantity' => $quantity,
        ]);
    }

    private function placeOrder(User $user, int $productId, int $quantity)
    {
        $this->seedCart($user, $productId, $quantity);

        return $this->actingAs($user)
            ->post(route('checkout.store'), [
                'customer_name' => 'مشترٍ',
                'phone' => '0500000000',
                'city' => 'صنعاء',
                'address' => 'شارع حدة',
                'checkout_token' => Str::random(40),
            ]);
    }

    public function test_order_decrements_stock_once(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $response = $this->placeOrder($user, $product->id, 2);

        $order = Order::where('user_id', $user->id)->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(2, (int) $order->items()->value('quantity'));
    }

    public function test_order_is_blocked_when_quantity_exceeds_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(2);

        $response = $this->placeOrder($user, $product->id, 3);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error', function (string $message) use ($product) {
            return str_contains($message, $product->name) && str_contains($message, 'المتاح 2 فقط');
        });

        $this->assertSame(0, Order::where('user_id', $user->id)->count());
        $this->assertSame(2, $product->fresh()->stock);

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('المتاح 2 فقط');

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_deleting_a_product_removes_it_from_the_shared_cart(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $this->seedCart($user, $product->id, 1);

        $product->delete();

        // السلة الآن جدول واحد مرتبط بمفتاح خارجي: حذف المنتج يحذفه من كل السلال.
        $this->assertSame(0, CartItem::where('user_id', $user->id)->count());

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'customer_name' => 'مشترٍ',
            'phone' => '0500000000',
            'city' => 'صنعاء',
            'address' => 'شارع حدة',
            'checkout_token' => Str::random(40),
        ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'سلتك فارغة'));

        $this->assertSame(0, Order::where('user_id', $user->id)->count());
    }

    public function test_cancelling_order_restores_stock(): void
    {
        $admin = $this->makeUser(true);
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $this->placeOrder($user, $product->id, 2);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(3, $product->fresh()->stock);

        $this->actingAs($admin)
            ->put(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);

        $this->actingAs($admin)
            ->put(route('admin.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame(5, $product->fresh()->stock);
    }
}
