<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng hóa đơn trên database mới; bỏ qua bảng tương thích đã có để giữ dữ liệu SQL cũ.
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            $requiredColumns = [
                'id',
                'user_id',
                'total',
                'status',
                'payment_status',
                'created_at',
                'updated_at',
            ];

            $missingColumns = array_values(array_filter(
                $requiredColumns,
                fn (string $column): bool => ! Schema::hasColumn('orders', $column)
            ));

            if ($missingColumns !== []) {
                throw new RuntimeException(
                    'Bảng orders đã tồn tại nhưng thiếu cột cần cho API: '.implode(', ', $missingColumns).'.'
                );
            }

            return;
        }

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            // Giữ hóa đơn nếu tài khoản User bị xóa; quản lý dữ liệu lịch sử không cascade.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total', 12, 2);
            // Mã trạng thái do nhóm chốt chung trước khi Hậu triển khai luồng Order Detail.
            $table->unsignedTinyInteger('status');
            $table->unsignedTinyInteger('payment_status');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    // Không tự động xóa hóa đơn khi rollback để bảo vệ dữ liệu đã có trên SQL cũ.
    public function down(): void
    {
        // Bảng orders có thể đã tồn tại trước migration này và chứa hóa đơn cần giữ lại.
    }
};
