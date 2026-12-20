<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo hai bảng giỏ hàng nếu database chưa có. Với bảng đã nhập từ SQL, kiểm tra khóa chống trùng.
    public function up(): void
    {
        $hasCarts = Schema::hasTable('carts');
        $hasItems = Schema::hasTable('cart_items');
        $addCartUnique = $hasCarts && ! Schema::hasIndex('carts', ['user_id'], 'unique');
        $addItemUnique = $hasItems && ! Schema::hasIndex('cart_items', ['cart_id', 'product_id'], 'unique');

        // Dừng trước khi sửa bảng nếu một người có nhiều giỏ hoặc một sản phẩm có nhiều dòng trong cùng giỏ.
        if ($addCartUnique && DB::table('carts')->whereNotNull('user_id')->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Bảng carts có nhiều giỏ cho cùng một User. Cần thống nhất cách xử lý dữ liệu trước khi chạy migration.');
        }
        if ($addItemUnique && DB::table('cart_items')->groupBy('cart_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Bảng cart_items có dòng sản phẩm trùng. Cần thống nhất cách xử lý dữ liệu trước khi chạy migration.');
        }

        if (! $hasCarts) {
            Schema::create('carts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('session_key', 100)->nullable()->unique();
                $table->timestamp('created_at')->nullable();
                $table->unique('user_id', 'carts_user_id_created_unique');
            });
        } elseif ($addCartUnique) {
            Schema::table('carts', fn (Blueprint $table) => $table->unique('user_id', 'carts_user_id_adopted_unique'));
        }

        if (! $hasItems) {
            Schema::create('cart_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained();
                $table->integer('quantity')->default(1);
                $table->unique(['cart_id', 'product_id'], 'cart_items_pair_created_unique');
            });
        } elseif ($addItemUnique) {
            Schema::table('cart_items', fn (Blueprint $table) => $table->unique(['cart_id', 'product_id'], 'cart_items_pair_adopted_unique'));
        }
    }

    // Khi quay lại phiên bản trước, chỉ bỏ bảng hoặc khóa được tạo bởi migration này.
    public function down(): void
    {
        // Bảng từ SQL có sẵn được giữ lại khi hoàn tác migration.
        if (Schema::hasIndex('cart_items', 'cart_items_pair_created_unique')) {
            Schema::drop('cart_items');
        } elseif (Schema::hasIndex('cart_items', 'cart_items_pair_adopted_unique')) {
            Schema::table('cart_items', fn (Blueprint $table) => $table->dropUnique('cart_items_pair_adopted_unique'));
        }
        if (Schema::hasIndex('carts', 'carts_user_id_created_unique')) {
            Schema::drop('carts');
        } elseif (Schema::hasIndex('carts', 'carts_user_id_adopted_unique')) {
            Schema::table('carts', fn (Blueprint $table) => $table->dropUnique('carts_user_id_adopted_unique'));
        }
    }
};
