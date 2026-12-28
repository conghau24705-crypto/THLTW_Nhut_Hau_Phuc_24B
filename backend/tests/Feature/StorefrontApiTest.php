<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_returns_active_products_and_resolves_slugs(): void
    {
        $category = DB::table('categories')->insertGetId(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        Product::create(['category_id' => $category, 'name' => 'Sản phẩm thử', 'slug' => 'san-pham-thu', 'price' => 100000, 'stock' => 5, 'status' => 1]);
        Product::create(['category_id' => $category, 'name' => 'Đã ẩn', 'slug' => 'da-an', 'price' => 50000, 'status' => 0]);

        $this->getJson('/api/products')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'san-pham-thu');
        $this->getJson('/api/products/slug/san-pham-thu')->assertOk()
            ->assertJsonPath('data.category.name', 'Phụ kiện');
        $this->getJson('/api/products/slug/da-an')->assertNotFound();
        $this->getJson('/api/products/slug/khong-ton-tai')->assertNotFound();
    }

    public function test_member_can_register_login_update_and_logout(): void
    {
        $credentials = ['email' => 'phuc@example.test', 'password' => 'test-password'];
        $registered = $this->postJson('/api/auth/register', $credentials + [
            'full_name' => 'Nguyễn Hoàng Phúc', 'password_confirmation' => 'test-password',
        ])->assertCreated()->assertJsonPath('member.email', $credentials['email']);
        $this->postJson('/api/auth/login', $credentials)->assertOk()->assertJsonStructure(['token', 'member']);
        $token = $registered->json('token');
        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.full_name', 'Nguyễn Hoàng Phúc');
        $this->withToken($token)->patchJson('/api/auth/me', ['phone' => '0901234567'])
            ->assertOk()->assertJsonPath('member.phone', '0901234567');
        $this->withToken($token)->patchJson('/api/auth/me', ['email' => 'changed@example.test'])->assertUnprocessable();
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
    }

    public function test_member_can_add_to_cart_and_checkout_into_a_persistent_order(): void
    {
        $credentials = ['email' => 'buyer@example.test', 'password' => 'test-password'];
        $registered = $this->postJson('/api/auth/register', $credentials + [
            'full_name' => 'Người mua thử',
            'password_confirmation' => 'test-password',
        ])->assertCreated();
        $token = $registered->json('token');

        $category = DB::table('categories')->insertGetId(['name' => 'Mô hình', 'slug' => 'mo-hinh']);
        $product = Product::create([
            'category_id' => $category,
            'name' => 'Mô hình thử',
            'slug' => 'mo-hinh-thu',
            'price' => 125000,
            'stock' => 5,
            'status' => 1,
        ]);

        $item = $this->withToken($token)->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertCreated()->assertJsonPath('data.quantity', 1);
        $itemId = $item->json('data.id');

        $this->withToken($token)->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('data.quantity', 2);
        $this->withToken($token)->patchJson("/api/cart/items/{$itemId}", ['quantity' => 2])
            ->assertOk()->assertJsonPath('data.quantity', 2);

        $this->withToken($token)->postJson('/api/orders', [
            'customer_name' => 'Người nhận thử',
            'phone' => '0901234567',
            'shipping_address' => 'Địa chỉ thử nghiệm',
            'payment_method' => 'cod',
        ])->assertCreated()
            ->assertJsonPath('data.total', '250000.00')
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.payment_status', 0);

        $orderId = DB::table('orders')->value('id');
        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_id' => $product->id,
            'product_name' => 'Mô hình thử',
            'quantity' => 2,
            'price' => '125000.00',
        ]);
        $this->assertDatabaseMissing('cart_items', ['id' => $itemId]);
        $this->withToken($token)->getJson('/api/cart')->assertOk()
            ->assertJsonPath('data.items', []);

        $this->withToken($token)->getJson('/api/orders')->assertOk()
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.total', '250000.00');
        $this->withToken($token)->getJson("/api/orders/{$orderId}")->assertOk()
            ->assertJsonPath('data.customer_name', 'Người nhận thử')
            ->assertJsonPath('data.items.0.product_name', 'Mô hình thử');

        Admin::unguarded(fn () => Admin::create([
            'username' => 'dashboard-admin',
            'password' => 'admin-password',
            'full_name' => 'Admin thử',
            'role' => 'admin',
            'status' => 1,
        ]));
        $adminToken = $this->postJson('/api/admin/login', [
            'username' => 'dashboard-admin',
            'password' => 'admin-password',
        ])->assertOk()->json('token');
        $adminPersonalToken = PersonalAccessToken::findToken($adminToken);
        $this->assertInstanceOf(Admin::class, $adminPersonalToken?->tokenable);
        $this->assertSame(1, (int) $adminPersonalToken?->tokenable?->status);
        Auth::forgetGuards();
        $this->withToken($adminToken)->getJson('/api/admin/me')->assertOk()
            ->assertJsonPath('data.username', 'dashboard-admin');

        $adminOrders = $this->withToken($adminToken)->getJson('/api/admin/orders');
        $this->assertSame(200, $adminOrders->status(), $adminOrders->getContent());
        $adminOrders
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.total', '250000.00');
        $this->withToken($adminToken)->getJson("/api/admin/orders/{$orderId}")->assertOk()
            ->assertJsonPath('data.customer_name', 'Người nhận thử')
            ->assertJsonPath('data.items.0.product_name', 'Mô hình thử');
        $this->withToken($adminToken)->patchJson("/api/admin/orders/{$orderId}/status", ['status' => 1])
            ->assertOk()->assertJsonPath('data.status', 1);
        $this->withToken($adminToken)->patchJson("/api/admin/orders/{$orderId}/status", ['status' => 2])
            ->assertOk()->assertJsonPath('data.status', 2);
        $this->withToken($adminToken)->patchJson("/api/admin/orders/{$orderId}/payment-status", ['payment_status' => 1])
            ->assertOk()->assertJsonPath('data.payment_status', 1);
    }
}
