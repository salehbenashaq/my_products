<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * حماية إتمام الطلب من التكرار والتزامن:
 * لا طلبان لنفس الإرسال، ولا خصم مخزون مرتين، ولا مخزون سالب.
 */
class CheckoutRaceTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $prefix = 'buyer'): User
    {
        return User::create([
            'name' => 'مشترٍ',
            'email' => $prefix.'-'.uniqid().'@example.test',
            'password' => 'secret',
            'is_admin' => false,
        ]);
    }

    private function makeProduct(int $stock, float $price = 100): Product
    {
        $category = Category::create(['name' => 'فئة-'.uniqid()]);

        return Product::create([
            'name' => 'قطعة-'.uniqid(),
            'price' => $price,
            'category_id' => $category->id,
            'stock' => $stock,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function shippingData(): array
    {
        return [
            'customer_name' => 'مشترٍ',
            'phone' => '0500000000',
            'city' => 'صنعاء',
            'address' => 'شارع حدة',
        ];
    }

    private function fillCart(User $user, int $productId, int $quantity): void
    {
        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $productId,
            'quantity' => $quantity,
        ]);
    }

    private function apiCheckout(User $user, string $productId, int $quantity, ?string $idempotencyKey = null)
    {
        Sanctum::actingAs($user);

        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $productId,
            'quantity' => $quantity,
        ]);

        $headers = ['Accept' => 'application/json'];

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return $this->withHeaders($headers)->postJson(route('api.orders.store'), $this->shippingData());
    }

    public function test_checkout_page_carries_a_one_time_token(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $this->fillCart($user, $product->id, 1);

        $response = $this->actingAs($user)->get(route('checkout.create'));

        $response->assertOk();
        $this->assertSame(40, strlen((string) session('checkout.token')));
        $response->assertSee('name="checkout_token"', false);
    }

    public function test_web_double_submit_of_the_same_form_creates_one_order(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        $token = Str::random(40);
        $payload = $this->shippingData() + ['checkout_token' => $token];

        // النقر المزدوج أو إعادة الإرسال: الطلب نفسه برمز واحد.
        $this->fillCart($user, $product->id, 2);

        $first = $this->actingAs($user)->post(route('checkout.store'), $payload);
        $second = $this->actingAs($user)->post(route('checkout.store'), $payload);

        $first->assertRedirect();
        $second->assertRedirect(route('orders.index'));
        $second->assertSessionHas('info', fn (string $message): bool => str_contains($message, 'تم استلام هذا الطلب مسبقًا'));

        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_web_second_submission_with_a_fresh_token_does_not_duplicate_the_order(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $this->fillCart($user, $product->id, 2);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->shippingData() + ['checkout_token' => Str::random(40)])
            ->assertRedirect();

        // سلة الجلسة أُفرغت، فأي محاولة أخرى ترفض قبل الوصول إلى المخزون.
        $this->actingAs($user)
            ->post(route('checkout.store'), $this->shippingData() + ['checkout_token' => Str::random(40)])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'سلتك فارغة'));

        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_web_request_without_checkout_token_is_rejected(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $this->fillCart($user, $product->id, 1);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->shippingData())
            ->assertSessionHasErrors('checkout_token');

        $this->assertSame(0, Order::where('user_id', $user->id)->count());
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_api_replay_with_same_idempotency_key_returns_the_same_order_id(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        $key = 'key-'.uniqid();

        $first = $this->apiCheckout($user, $product->id, 2, $key);
        $first->assertStatus(201);

        // محاكاة عميل يعيد الطلب نفسه بعد انقطاع الشبكة، والسلة لم تُفرَّغ في نسخته.
        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $replay = $this->withHeaders([
            'Accept' => 'application/json',
            'Idempotency-Key' => $key,
        ])->postJson(route('api.orders.store'), $this->shippingData());

        $replay->assertStatus(200);

        $this->assertSame($first->json('data.id'), $replay->json('data.id'));
        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_api_second_submission_without_key_is_blocked_by_the_emptied_cart(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $this->apiCheckout($user, $product->id, 2)->assertStatus(201);

        // السلة أُفرغت داخل نفس المعاملة، فإعادة المحاولة لا تجد ما تشتريه.
        $second = $this->withHeaders(['Accept' => 'application/json'])
            ->postJson(route('api.orders.store'), $this->shippingData());

        $second->assertStatus(422);

        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_last_unit_is_sold_once_across_two_buyers(): void
    {
        $first = $this->makeUser('first');
        $second = $this->makeUser('second');
        $product = $this->makeProduct(1);

        $this->apiCheckout($first, $product->id, 1)->assertStatus(201);

        $this->apiCheckout($second, $product->id, 1)->assertStatus(422);

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, Order::count());
        $this->assertSame(0, Order::where('user_id', $second->id)->count());
    }

    public function test_stock_never_goes_negative_after_repeated_attempts(): void
    {
        $product = $this->makeProduct(1);

        for ($i = 0; $i < 3; $i++) {
            $user = $this->makeUser('retry');
            $this->apiCheckout($user, $product->id, 1);
        }

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, Order::count());
    }
}
