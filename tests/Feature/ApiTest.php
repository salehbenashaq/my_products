<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusChangedMail;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * اختبارات آلية لواجهة REST: الحماية بالتوكن، السلة، الطلب، الكوبونات، وواجهة الإدارة.
 */
class ApiTest extends TestCase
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

    private function makeProduct(int $stock = 5, float $price = 100): Product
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
     * توكن حقيقي بصلاحيات محددة (لا يمكن تجاوزه بصلاحية *).
     */
    private function token(User $user, ?array $abilities = null): string
    {
        $abilities ??= $user->isAdmin() ? ['buyer', 'admin'] : ['buyer'];

        return $user->createToken('test-device', $abilities)->plainTextToken;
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

    /**
     * كل طلب بتوكن جديد يحتاج نسيان الحارس المحلول سابقًا داخل الاختبار نفسه.
     */
    private function asToken(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$token,
        ]);
    }

    private function postWithToken(string $token, string $uri, array $payload = [])
    {
        return $this->asToken($token)->postJson($uri, $payload);
    }

    public function test_protected_endpoints_reject_requests_without_a_token(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
        $this->getJson('/api/cart')->assertStatus(401);
        $this->getJson('/api/orders')->assertStatus(401);
        $this->postJson('/api/orders', $this->shippingData())->assertStatus(401);
    }

    public function test_login_issues_a_token_with_the_owner_abilities(): void
    {
        $buyer = $this->makeUser();
        $admin = $this->makeUser(true);

        $buyerResponse = $this->postJson('/api/login', ['email' => $buyer->email, 'password' => 'secret'])
            ->assertStatus(201)
            ->assertJsonPath('abilities', ['buyer']);

        $this->assertNotEmpty($buyerResponse->json('token'));

        $this->postJson('/api/login', ['email' => $admin->email, 'password' => 'secret'])
            ->assertStatus(201)
            ->assertJsonPath('abilities', ['buyer', 'admin']);
    }

    public function test_login_rejects_wrong_credentials(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-pass'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_products_index_supports_search_sort_and_pagination(): void
    {
        $cheap = $this->makeProduct(5, 50);
        $pricey = $this->makeProduct(5, 900);

        $this->getJson('/api/products?sort=price_asc&per_page=50')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'price', 'stock', 'image_url']], 'meta']);

        $found = $this->getJson('/api/products?name='.urlencode($cheap->name))
            ->assertOk();

        $ids = collect($found->json('data'))->pluck('id')->all();
        $this->assertContains($cheap->id, $ids);
        $this->assertNotContains($pricey->id, $ids);
    }

    public function test_product_show_returns_404_for_unknown_product(): void
    {
        $this->getJson('/api/products/999999')->assertStatus(404);
    }

    public function test_cart_can_add_update_and_remove_items(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        $token = $this->token($user);

        $this->postWithToken($token, '/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertStatus(201)
            ->assertJsonPath('data.count', 2);

        $this->asToken($token)
            ->patchJson('/api/cart/items/'.$product->id, ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.count', 3);

        $this->asToken($token)
            ->deleteJson('/api/cart/items/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.count', 0);
    }

    public function test_cart_rejects_quantity_above_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(2);

        $this->postWithToken($this->token($user), '/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertStatus(422);
    }

    public function test_order_creation_decrements_stock_and_empties_the_cart(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        $token = $this->token($user);

        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 2]);

        $response = $this->postWithToken($token, '/api/orders', $this->shippingData())
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        $order = Order::findOrFail($response->json('data.id'));

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, CartItem::where('user_id', $user->id)->count());
        $this->assertSame(2, (int) $order->items()->value('quantity'));
    }

    public function test_order_sends_a_confirmation_email(): void
    {
        Mail::fake();

        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->postWithToken($this->token($user), '/api/orders', $this->shippingData())->assertStatus(201);

        Mail::assertSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail) => $mail->hasTo($user->email));
    }

    public function test_coupon_applies_a_discount_to_the_order(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5, 100);

        $coupon = Coupon::create([
            'code' => 'SAVE10',
            'type' => 'percent',
            'value' => 10,
            'min_subtotal' => 0,
            'active' => true,
        ]);

        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 2]);

        $response = $this->postWithToken($this->token($user), '/api/orders', $this->shippingData() + [
            'coupon_code' => 'SAVE10',
        ])->assertStatus(201);

        // 200 مجموع فرعي + 25 شحن − 20 خصم = 205
        $response->assertJsonPath('data.discount', 20)
            ->assertJsonPath('data.total', 205)
            ->assertJsonPath('data.coupon_code', 'SAVE10');

        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_unknown_coupon_is_rejected_without_creating_an_order(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->postWithToken($this->token($user), '/api/orders', $this->shippingData() + [
            'coupon_code' => 'NOPE',
        ])->assertStatus(422)->assertJsonValidationErrors('coupon_code');

        $this->assertSame(0, Order::where('user_id', $user->id)->count());
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_admin_endpoints_reject_a_buyer_token(): void
    {
        $buyer = $this->makeUser();
        $admin = $this->makeUser(true);

        $this->asToken($this->token($buyer))
            ->getJson('/api/admin/stats')
            ->assertStatus(403);

        $this->asToken($this->token($admin))
            ->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonStructure(['data' => ['revenue', 'orders', 'products', 'users']]);
    }

    public function test_admin_can_create_update_and_delete_a_product(): void
    {
        $admin = $this->makeUser(true);
        $category = Category::create(['name' => 'فئة-'.uniqid()]);
        $token = $this->token($admin);

        $created = $this->postWithToken($token, '/api/admin/products', [
            'name' => 'منتج إداري',
            'price' => 250,
            'stock' => 4,
            'category_id' => $category->id,
        ])->assertStatus(201);

        $productId = $created->json('data.id');

        $this->asToken($token)
            ->putJson('/api/admin/products/'.$productId, [
                'name' => 'منتج إداري محدّث',
                'price' => 300,
                'stock' => 2,
                'category_id' => $category->id,
            ])->assertOk()
            ->assertJsonPath('data.stock', 2);

        $this->asToken($token)
            ->deleteJson('/api/admin/products/'.$productId)
            ->assertOk();

        $this->assertNull(Product::find($productId));
    }

    public function test_admin_status_change_restores_stock_and_notifies_the_buyer(): void
    {
        Mail::fake();

        $admin = $this->makeUser(true);
        $buyer = $this->makeUser();
        $product = $this->makeProduct(5);

        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'quantity' => 2]);

        $orderId = $this->postWithToken($this->token($buyer), '/api/orders', $this->shippingData())
            ->assertStatus(201)
            ->json('data.id');

        $this->assertSame(3, $product->fresh()->stock);

        $this->asToken($this->token($admin))
            ->putJson('/api/admin/orders/'.$orderId.'/status', ['status' => 'cancelled'])
            ->assertOk();

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('cancelled', Order::findOrFail($orderId)->status);

        Mail::assertSent(OrderStatusChangedMail::class);
    }

    public function test_web_review_needs_moderation_and_wishlist_toggles(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser(true);
        $product = $this->makeProduct(5);

        $this->actingAs($user)
            ->post(route('reviews.store', $product), ['rating' => 4, 'body' => 'قطعة ممتازة'])
            ->assertRedirect(route('products.show', $product));

        $review = Review::where('product_id', $product->id)->firstOrFail();
        $this->assertFalse($review->approved);

        $this->actingAs($user)->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('قطعة ممتازة');

        $this->actingAs($admin)
            ->put(route('admin.reviews.toggle', $review))
            ->assertRedirect(route('admin.reviews.index'));

        $this->actingAs($user)->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('قطعة ممتازة');

        $this->actingAs($user)->post(route('wishlist.toggle', $product))->assertRedirect();
        $this->assertSame(1, Wishlist::where('user_id', $user->id)->where('product_id', $product->id)->count());

        $this->actingAs($user)->get(route('wishlist.index'))->assertOk()->assertSee($product->name);
    }

    public function test_admin_pages_render_for_an_administrator(): void
    {
        $admin = $this->makeUser(true);
        $product = $this->makeProduct(5);

        foreach ([
            route('admin.stats.index'),
            route('admin.reviews.index'),
            route('admin.coupons.index'),
            route('admin.orders.index'),
            route('admin.products.edit', $product),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_locale_switch_is_persisted_in_the_session(): void
    {
        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->assertSame('en', session('locale'));

        $this->get(route('locale.switch', 'de'))->assertStatus(404);
    }
}
