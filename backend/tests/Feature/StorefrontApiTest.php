<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
}
