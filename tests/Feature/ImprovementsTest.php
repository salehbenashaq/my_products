<?php

namespace Tests\Feature;

use App\Mail\OrderStatusChangedMail;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ImprovementsTest extends TestCase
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

    private function makeProduct(int $stock = 5, float $price = 100, array $extra = []): Product
    {
        $category = Category::create(['name' => 'فئة-'.uniqid()]);

        return Product::create([
            'name' => 'قطعة-'.uniqid(),
            'price' => $price,
            'category_id' => $category->id,
            'stock' => $stock,
            ...$extra,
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

    private function token(User $user): string
    {
        return $user->createToken('test', $user->isAdmin() ? ['buyer', 'admin'] : ['buyer'])->plainTextToken;
    }

    private function asToken(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$token,
        ]);
    }

    private function placeOrder(User $user, Product $product, int $quantity = 1, array $payload = [])
    {
        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);

        return $this->asToken($this->token($user))
            ->postJson('/api/orders', $this->shippingData() + $payload);
    }

    public function test_customer_can_cancel_own_pending_order_within_the_window(): void
    {
        Mail::fake();

        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $orderId = $this->placeOrder($user, $product, 2)->assertStatus(201)->json('data.id');
        $this->assertSame(3, $product->fresh()->stock);

        $order = Order::findOrFail($orderId);

        $this->actingAs($user)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);

        Mail::assertSent(OrderStatusChangedMail::class, fn (OrderStatusChangedMail $mail) => $mail->hasTo($user->email));
    }

    public function test_cancellation_is_blocked_outside_the_window_or_for_another_user(): void
    {
        $user = $this->makeUser();
        $intruder = $this->makeUser();
        $product = $this->makeProduct(5);

        $order = Order::findOrFail($this->placeOrder($user, $product, 1)->json('data.id'));

        // مستخدم آخر لا يستطيع إلغاء طلب غيره.
        $this->actingAs($intruder)
            ->post(route('orders.cancel', $order))
            ->assertStatus(403);

        // بعد انتهاء المدة (60 دقيقة) يُرفض الإلغاء.
        $order->forceFill(['created_at' => now()->subMinutes(61)])->save();

        $this->actingAs($user)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_percentage_coupon_respects_the_max_discount_cap(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5, 100);

        Coupon::create([
            'code' => 'HALF',
            'type' => 'percent',
            'value' => 50,
            'max_discount' => 15,
            'active' => true,
        ]);

        // 200 مجموع فرعي → خصم 50% = 100 لكن السقف 15، والشحن 25.
        $this->placeOrder($user, $product, 2, ['coupon_code' => 'HALF'])
            ->assertStatus(201)
            ->assertJsonPath('data.discount', 15)
            ->assertJsonPath('data.total', 210);
    }

    public function test_coupon_per_user_limit_blocks_a_second_order(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5, 100);

        Coupon::create([
            'code' => 'ONCE',
            'type' => 'fixed',
            'value' => 10,
            'per_user_limit' => 1,
            'active' => true,
        ]);

        $this->placeOrder($user, $product, 1, ['coupon_code' => 'ONCE'])->assertStatus(201);

        $this->placeOrder($user, $product, 1, ['coupon_code' => 'ONCE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('coupon_code');

        $this->assertSame(1, Order::where('user_id', $user->id)->count());
    }

    public function test_admin_api_can_create_and_toggle_coupons(): void
    {
        $admin = $this->makeUser(true);
        $buyer = $this->makeUser();

        $created = $this->asToken($this->token($admin))
            ->postJson('/api/admin/coupons', [
                'code' => 'eid20',
                'type' => 'fixed',
                'value' => 20,
                'per_user_limit' => 2,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'EID20');

        $couponId = $created->json('data.id');

        $this->asToken($this->token($admin))
            ->putJson('/api/admin/coupons/'.$couponId.'/toggle')
            ->assertOk()
            ->assertJsonPath('data.active', false);

        $this->asToken($this->token($buyer))
            ->postJson('/api/admin/coupons', ['code' => 'NOPE', 'type' => 'fixed', 'value' => 1])
            ->assertStatus(403);
    }

    public function test_english_catalog_names_are_shown_and_description_is_searchable(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5, 100, [
            'name' => 'عود ملكي',
            'name_en' => 'Royal Oud',
            'description_en' => 'Smoky oud with a warm finish',
            'description' => 'عود فاخر',
        ]);

        $this->actingAs($user)->withSession(['locale' => 'en'])
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Royal Oud')
            ->assertDontSee('عود ملكي');

        // البحث يعمل أيضًا في الوصف الإنجليزي.
        $this->actingAs($user)->withSession(['locale' => 'en'])
            ->get(route('products.index', ['name' => 'Smoky']))
            ->assertOk()
            ->assertSee('Royal Oud');

        // والعربية تبقى كما هي عند العودة إليها.
        $this->actingAs($user)->withSession(['locale' => 'ar'])
            ->get(route('products.index'))
            ->assertSee('عود ملكي');
    }

    public function test_expire_pending_command_cancels_stale_orders_and_returns_stock(): void
    {
        Mail::fake();

        $user = $this->makeUser();
        $product = $this->makeProduct(5);

        $staleId = $this->placeOrder($user, $product, 2)->json('data.id');
        $freshId = $this->placeOrder($user, $product, 1)->json('data.id');

        $this->assertSame(2, $product->fresh()->stock);

        Order::whereKey($staleId)->update(['created_at' => now()->subDays(5)]);

        $this->artisan('orders:expire-pending', ['--days' => 3])->assertExitCode(0);

        $this->assertSame('cancelled', Order::findOrFail($staleId)->status);
        $this->assertSame('pending', Order::findOrFail($freshId)->status);
        // أُعيدت قطة الطلب القديم فقط.
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_database_backup_command_writes_a_gzip_dump(): void
    {
        $directory = storage_path('backups-test-'.uniqid());

        try {
            $this->artisan('db:backup', ['--path' => $directory, '--keep-days' => 7])
                ->assertExitCode(0);

            $files = glob($directory.'/*.sql.gz');
            $this->assertNotEmpty($files);

            $dump = gzdecode((string) file_get_contents($files[0]));
            $this->assertIsString($dump);
            $this->assertStringContainsString('CREATE TABLE', $dump);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
