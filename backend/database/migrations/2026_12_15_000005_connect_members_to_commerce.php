<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $userColumn = collect(Schema::getColumns('orders'))->firstWhere('name', 'user_id');
        if (! $userColumn['nullable']) {
            Schema::table('orders', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable()->change());
        }

        Schema::table('carts', function (Blueprint $table): void {
            $table->foreignId('member_id')->nullable()->unique()->constrained('members')->cascadeOnDelete();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $table->index(['member_id', 'created_at']);
            $table->boolean('stock_reserved')->default(false);
        });
    }

    public function down(): void
    {
        if (DB::table('carts')->whereNotNull('member_id')->exists()
            || DB::table('orders')->whereNotNull('member_id')->orWhere('stock_reserved', true)->exists()) {
            throw new RuntimeException('Cần giữ liên kết giỏ hàng, đơn hàng và tồn kho đã phát sinh.');
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['member_id', 'created_at']);
            $table->dropConstrainedForeignId('member_id');
            $table->dropColumn('stock_reserved');
        });

        Schema::table('carts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('member_id');
        });
    }
};
