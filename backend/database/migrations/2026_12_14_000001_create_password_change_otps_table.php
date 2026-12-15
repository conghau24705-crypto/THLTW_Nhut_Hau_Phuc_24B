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
            // Lưu các mốc thời gian OTP bằng DATETIME trên MySQL/MariaDB.
            $table->dateTime('sent_at');
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('send_window_started_at');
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
