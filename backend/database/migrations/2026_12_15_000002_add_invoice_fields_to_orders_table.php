<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $textFields = [
            'customer_name' => 100,
            'phone' => 20,
            'email' => 150,
            'shipping_address' => 255,
            'payment_method' => 50,
        ];
        $missingTextFields = array_diff_key($textFields, array_flip(Schema::getColumnListing('orders')));
        $missingMoneyFields = array_values(array_filter(
            ['subtotal', 'discount'],
            fn (string $column): bool => ! Schema::hasColumn('orders', $column)
        ));

        if ($missingTextFields === [] && $missingMoneyFields === []) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) use ($missingTextFields, $missingMoneyFields): void {
            foreach ($missingTextFields as $column => $length) {
                $table->string($column, $length)->nullable();
            }
            foreach ($missingMoneyFields as $column) {
                $table->decimal($column, 12, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Giữ thông tin hóa đơn đã lưu và các cột có sẵn từ bộ SQL cũ.
    }
};
