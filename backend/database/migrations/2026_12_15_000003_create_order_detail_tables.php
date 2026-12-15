<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ITEMS_INDEX = 'order_items_order_lookup_index';

    private const HISTORIES_INDEX = 'order_status_histories_order_lookup_index';

    public function up(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('products')) {
            throw new RuntimeException('Cần tạo bảng orders và products trước migration chi tiết hóa đơn.');
        }

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('product_name', 200);
                $table->integer('quantity');
                $table->decimal('price', 12, 2);
                $table->index(['order_id', 'id'], self::ITEMS_INDEX);
            });
        }

        if (! Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->tinyInteger('status');
                $table->string('note')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index(['order_id', 'id'], self::HISTORIES_INDEX);
            });
        }
    }

    public function down(): void
    {
        // Chỉ gỡ các bảng có chỉ mục do migration này tạo để giữ lại bảng nhập từ SQL cũ.
        if (Schema::hasTable('order_status_histories') && Schema::hasIndex('order_status_histories', self::HISTORIES_INDEX)) {
            Schema::drop('order_status_histories');
        }

        if (Schema::hasTable('order_items') && Schema::hasIndex('order_items', self::ITEMS_INDEX)) {
            Schema::drop('order_items');
        }
    }
};
