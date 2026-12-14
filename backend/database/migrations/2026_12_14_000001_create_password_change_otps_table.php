<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Mỗi tài khoản có một bản ghi mã hiện tại và bộ đếm gửi lại.
    public function up(): void
    {
        Schema::create('password_change_otps', function (Blueprint $table): void {
            $table->string('account_type', 100);
            $table->unsignedBigInteger('account_id');
            $table->string('email', 254);
            $table->char('code_digest', 64);
            $table->unsignedTinyInteger('attempts');
            $table->timestamp('sent_at');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('send_window_started_at');
            $table->unsignedTinyInteger('send_count');
            $table->primary(['account_type', 'account_id']);
        });
    }

    // Xóa bảng mã OTP khi hoàn tác migration.
    public function down(): void
    {
        Schema::dropIfExists('password_change_otps');
    }
};
